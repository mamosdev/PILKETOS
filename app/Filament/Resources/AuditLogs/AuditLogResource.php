<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Models\AuditLog;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $modelLabel = 'Log Audit';

    protected static ?string $pluralModelLabel = 'Log Audit';

    protected static string|\UnitEnum|null $navigationGroup = 'Keamanan';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y, H:i:s')->sortable(),
                TextColumn::make('user.name')->label('Pengguna')->placeholder('—'),
                TextColumn::make('action')->label('Aksi')->badge(),
                TextColumn::make('description')->label('Keterangan')->wrap()->searchable(),
                TextColumn::make('meta')
                    ->label('Detail')
                    ->formatStateUsing(fn ($state) => $state ? json_encode($state, JSON_UNESCAPED_UNICODE) : '—')
                    ->limit(120)
                    ->wrap(),
                TextColumn::make('ip_address')->label('IP'),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->label('Aksi')
                    ->options(fn () => AuditLog::query()->distinct()->orderBy('action')->pluck('action', 'action')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAuditLogs::route('/')];
    }
}