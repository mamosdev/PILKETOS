<?php

namespace App\Filament\Resources\Elections\RelationManagers;

use App\Models\AuditLog;
use App\Models\Participation;
use App\Services\VoterSpreadsheet;
use App\Support\TokenGenerator;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class ParticipationsRelationManager extends RelationManager
{
    protected static string $relationship = 'participations';

    protected static ?string $title = 'Daftar Pemilih (DPT)';

    public function table(Table $table): Table
    {
        $election = $this->getOwnerRecord();

        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('voter.identifier')->label('NISN')->searchable(),
                TextColumn::make('voter.name')->label('Nama')->searchable(),
                TextColumn::make('voter.group_name')->label('Kelas')->searchable(),
                IconColumn::make('has_token')
                    ->label('Token')
                    ->boolean()
                    ->state(fn (Participation $record) => filled($record->token_hash)),
                IconColumn::make('has_voted')->label('Sudah memilih')->boolean(),
                TextColumn::make('voted_at')->label('Waktu')->dateTime('H:i')->placeholder('-'),
            ])
            ->filters([
                TernaryFilter::make('has_voted')
                    ->label('Status memilih')
                    ->trueLabel('Sudah memilih')
                    ->falseLabel('Belum memilih'),
            ])
            ->headerActions([
                Action::make('downloadTemplate')
                    ->label('Unduh Template Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->tooltip('Template .xlsx: kolom NISN sudah berformat Teks dan Angkatan punya pilihan.')
                    ->action(fn () => app(VoterSpreadsheet::class)->downloadTemplate()),

                Action::make('importExcel')
                    ->label('Impor Excel')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->modalHeading('Impor Daftar Pemilih')
                    ->modalDescription('Unggah template yang sudah diisi (.xlsx). CSV juga diterima. Semua baris diperiksa lebih dulu; jika ada yang salah, tidak ada data yang masuk.')
                    ->modalSubmitActionLabel('Impor')
                    ->schema([
                        FileUpload::make('file')
                            ->label('Berkas Excel atau CSV')
                            ->required()
                            ->disk('local')
                            ->directory('imports')
                            ->visibility('private')
                            ->maxSize(5120)
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                'text/csv',
                                'text/plain',
                                'application/csv',
                            ]),
                    ])
                    ->action(function (array $data) use ($election) {
                        $service = app(VoterSpreadsheet::class);

                        try {
                            $parsed = $service->parse(Storage::disk('local')->path($data['file']));

                            if ($parsed['errors']) {
                                $shown = collect($parsed['errors'])->take(8)->map(fn ($e) => e($e))->implode('<br>');
                                $more = count($parsed['errors']) - 8;

                                Notification::make()
                                    ->title('Impor dibatalkan: '.count($parsed['errors']).' kesalahan ditemukan')
                                    ->body(new HtmlString($shown.($more > 0 ? "<br>…dan {$more} kesalahan lain." : '').'<br><br>Perbaiki berkas lalu unggah ulang. Tidak ada data yang masuk.'))
                                    ->danger()
                                    ->persistent()
                                    ->send();

                                return;
                            }

                            $stats = $service->import($election, $parsed['rows']);

                            AuditLog::record('dpt.imported', $election, 'Impor DPT dari Excel/CSV: '.count($parsed['rows']).' baris', $stats + ['nisn_dipulihkan' => $parsed['fixed']]);

                            $body = "{$stats['new_voters']} siswa baru, {$stats['updated_voters']} diperbarui, {$stats['new_participants']} didaftarkan ke pemilihan ini";
                            $body .= $stats['already_registered'] ? " ({$stats['already_registered']} sudah terdaftar sebelumnya)." : '.';

                            if ($parsed['fixed']) {
                                $body .= " {$parsed['fixed']} NISN dipulihkan angka 0 di depannya: periksa kembali.";
                            }

                            Notification::make()->title('Impor selesai')->body($body)->success()->persistent()->send();
                        } finally {
                            // Data siswa tidak dibiarkan tersimpan di server
                            Storage::disk('local')->delete($data['file']);
                        }
                    }),

                Action::make('issueTokens')
                    ->label('Terbitkan Token')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('Token dibuat untuk pemilih yang belum punya token, lalu halaman kartu token dibuka. Token asli hanya tampil sekali dan tidak disimpan di database.')
                    ->action(function () use ($election) {
                        set_time_limit(0);

                        $cards = [];

                        $election->participations()
                            ->whereNull('token_hash')
                            ->with('voter')
                            ->chunkById(200, function ($chunk) use (&$cards) {
                                foreach ($chunk as $participation) {
                                    $token = TokenGenerator::make();

                                    $participation->update([
                                        'token_hash' => TokenGenerator::hash($token),
                                        'token_issued_at' => now(),
                                    ]);

                                    $cards[] = [
                                        'name' => $participation->voter->name,
                                        'group' => $participation->voter->group_name,
                                        'identifier' => $participation->voter->identifier,
                                        'token' => $token,
                                    ];
                                }
                            });

                        if (empty($cards)) {
                            Notification::make()->title('Semua pemilih sudah punya token')->warning()->send();

                            return;
                        }

                        AuditLog::record('token.issued', $election, 'Menerbitkan token untuk '.count($cards).' pemilih', [
                            'jumlah' => count($cards),
                        ]);

                        Cache::put('token-cards:'.$election->id.':'.auth()->id(), $cards, now()->addMinutes(15));

                        return $this->redirect(route('token-cards', $election));
                    }),
            ])
            ->recordActions([
                Action::make('resetToken')
                    ->label('Reset token')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->visible(fn (Participation $record) => ! $record->has_voted)
                    ->action(function (Participation $record) {
                        $token = TokenGenerator::make();

                        $record->update([
                            'token_hash' => TokenGenerator::hash($token),
                            'token_issued_at' => now(),
                        ]);

                        AuditLog::record('token.reset', $record->election, 'Reset token: '.$record->voter->name.' (NISN '.$record->voter->identifier.')');

                        Notification::make()
                            ->title('Token baru untuk '.$record->voter->name)
                            ->body("Token: {$token}")
                            ->success()
                            ->persistent()
                            ->send();
                    }),

                // Peserta yang sudah memilih tidak boleh dihapus: bisa didaftarkan ulang lalu memilih dua kali
                DeleteAction::make()->hidden(fn (Participation $record) => $record->has_voted),
            ]);
    }
}
