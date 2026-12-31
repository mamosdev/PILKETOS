<?php

namespace App\Services;

use App\Models\Election;
use App\Models\Participation;
use App\Models\Voter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class VoterSpreadsheet
{
    /** NISN selalu 10 digit. Angka 0 di depan yang hilang karena Excel dipulihkan. 0 = nonaktif. */
    public const NISN_LENGTH = 10;

    public const MAX_ROWS = 5000;

    private const ALIASES = [
        'identifier' => ['nisn', 'nis', 'nomor induk', 'nomor induk siswa nasional'],
        'name' => ['nama', 'nama lengkap', 'name'],
        'group_name' => ['kelas', 'rombel', 'rombongan belajar'],
        'cohort' => ['angkatan', 'tingkat', 'jenjang'],
    ];

    public function template(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('DPT');

        $sheet->fromArray([['NISN', 'Nama', 'Kelas', 'Angkatan']], null, 'A1');

        $sheet->getStyle('A1:D1')->getFont()->setBold(true)->getColor()->setRGB('1E3A8A');
        $sheet->getStyle('A1:D1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        $sheet->freezePane('A2');

        foreach (['A' => 18, 'B' => 36, 'C' => 18, 'D' => 12] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Kolom berformat Teks: angka 0 di depan NISN tidak hilang saat diketik
        $sheet->getStyle('A2:C2001')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        // Angkatan: pilihan X, XI, XII (peringatan saja, nilai lain tetap boleh)
        $validation = $sheet->getCell('D2')->getDataValidation();
        $validation->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_WARNING)
            ->setAllowBlank(true)
            ->setShowErrorMessage(true)
            ->setErrorTitle('Angkatan')
            ->setError('Pilih X, XI, atau XII agar grafik partisipasi per angkatan muncul.')
            ->setFormula1('"X,XI,XII"');

        for ($row = 3; $row <= 2001; $row++) {
            $sheet->getCell("D{$row}")->setDataValidation(clone $validation);
        }

        $help = $spreadsheet->createSheet();
        $help->setTitle('Petunjuk');
        $help->fromArray([
            ['Cara mengisi'],
            ['1. Isi data siswa mulai baris 2 pada sheet DPT. Jangan mengubah judul kolom.'],
            ['2. Satu baris satu siswa. NISN tidak boleh kembar.'],
            ['3. Kolom NISN sudah berformat Teks. Ketik langsung, termasuk angka 0 di depan.'],
            ['4. Angkatan: X, XI, atau XII.'],
            ['5. Simpan sebagai .xlsx, lalu unggah lewat tombol Impor Excel.'],
            [''],
            ['Contoh baris: 0090000001 | Aisyah Nur | X MIPA 1 | X'],
        ], null, 'A1');
        $help->getStyle('A1')->getFont()->setBold(true);
        $help->getColumnDimension('A')->setWidth(90);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = $this->template();

        return response()->streamDownload(
            fn () => (new Xlsx($spreadsheet))->save('php://output'),
            'template-dpt.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    /**
     * Membaca sheet pertama (.xlsx, .xls, atau CSV) dan memeriksa semua baris.
     *
     * @return array{rows: array<int, array>, errors: array<int, string>, fixed: int}
     */
    public function parse(string $path): array
    {
        try {
            $data = IOFactory::load($path)->getSheet(0)->toArray(null, false, true, false);
        } catch (Throwable) {
            return $this->failed('Berkas tidak bisa dibaca. Gunakan file .xlsx dari template, atau CSV.');
        }

        if (count($data) > self::MAX_ROWS + 1) {
            return $this->failed('Maksimal '.self::MAX_ROWS.' baris per berkas. Pecah menjadi beberapa berkas.');
        }

        $map = [];
        $headerSeen = false;
        $rows = [];
        $errors = [];
        $seen = [];
        $fixed = 0;

        foreach ($data as $i => $cells) {
            $line = $i + 1;
            $cells = array_map(fn ($v) => trim((string) $v), $cells);

            if (implode('', $cells) === '') {
                continue;
            }

            if (! $headerSeen) {
                $headerSeen = true;

                foreach ($cells as $col => $label) {
                    if ($key = $this->resolve($label)) {
                        $map[$key] = $col;
                    }
                }

                if (! isset($map['identifier'], $map['name'])) {
                    return $this->failed('Judul kolom NISN dan Nama tidak ditemukan di baris pertama. Gunakan template dari tombol Unduh Template Excel.');
                }

                continue;
            }

            $raw = preg_replace('/\s+/', '', $cells[$map['identifier']] ?? '');
            $nisn = $this->normalizeNisn($raw);

            if ($nisn !== $raw) {
                $fixed++;
            }

            $name = (string) Str::of($cells[$map['name']] ?? '')->squish();
            $group = isset($map['group_name']) ? (string) Str::of($cells[$map['group_name']] ?? '')->squish() : '';
            $cohort = isset($map['cohort']) ? Str::upper(trim($cells[$map['cohort']] ?? '')) : '';

            if ($nisn === '') {
                $errors[] = "Baris {$line}: NISN kosong.";
            } elseif (! preg_match('/^[A-Za-z0-9]{1,30}$/', $nisn)) {
                $errors[] = "Baris {$line}: NISN {$raw} tidak valid (hanya huruf dan angka, tanpa spasi atau tanda baca).";
            } elseif (isset($seen[$nisn])) {
                $errors[] = "Baris {$line}: NISN {$nisn} sudah muncul di baris {$seen[$nisn]}.";
            } else {
                $seen[$nisn] = $line;
            }

            if ($name === '') {
                $errors[] = "Baris {$line}: Nama kosong.";
            } elseif (mb_strlen($name) > 255) {
                $errors[] = "Baris {$line}: Nama terlalu panjang (maksimal 255 karakter).";
            }

            if (mb_strlen($group) > 50) {
                $errors[] = "Baris {$line}: Kelas terlalu panjang (maksimal 50 karakter).";
            }

            if (mb_strlen($cohort) > 10) {
                $errors[] = "Baris {$line}: Angkatan terlalu panjang (maksimal 10 karakter).";
            }

            $rows[] = [
                'identifier' => $nisn,
                'name' => $name,
                'group_name' => $group !== '' ? $group : null,
                'cohort' => $cohort !== '' ? $cohort : null,
            ];
        }

        if (! $errors && ! $rows) {
            $errors[] = 'Tidak ada data siswa di berkas.';
        }

        return ['rows' => $rows, 'errors' => $errors, 'fixed' => $fixed];
    }

    /**
     * Menyimpan hasil parse: semua atau tidak sama sekali. Aman dijalankan ulang (tanpa duplikat).
     *
     * @return array{new_voters: int, updated_voters: int, new_participants: int, already_registered: int}
     */
    public function import(Election $election, array $rows): array
    {
        return DB::transaction(function () use ($election, $rows) {
            $now = now();
            $stats = ['new_voters' => 0, 'updated_voters' => 0, 'new_participants' => 0, 'already_registered' => 0];

            foreach (array_chunk($rows, 500) as $chunk) {
                $identifiers = array_column($chunk, 'identifier');
                $existing = Voter::whereIn('identifier', $identifiers)->count();

                $stats['updated_voters'] += $existing;
                $stats['new_voters'] += count($identifiers) - $existing;

                Voter::upsert(
                    array_map(fn ($r) => $r + ['created_at' => $now, 'updated_at' => $now], $chunk),
                    ['identifier'],
                    ['name', 'group_name', 'cohort', 'updated_at']
                );

                $voterIds = Voter::whereIn('identifier', $identifiers)->pluck('id');

                $already = Participation::where('election_id', $election->id)
                    ->whereIn('voter_id', $voterIds)->count();

                $stats['already_registered'] += $already;
                $stats['new_participants'] += $voterIds->count() - $already;

                Participation::insertOrIgnore($voterIds->map(fn ($id) => [
                    'election_id' => $election->id,
                    'voter_id' => $id,
                    'has_voted' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            }

            return $stats;
        });
    }

    private function resolve(string $label): ?string
    {
        $label = (string) Str::of($label)->lower()->replaceMatches('/[^a-z0-9 ]/', '')->squish();

        foreach (self::ALIASES as $key => $names) {
            if (in_array($label, $names, true)) {
                return $key;
            }
        }

        return null;
    }

    private function normalizeNisn(string $value): string
    {
        // "90000001.0" (angka dari Excel) menjadi "90000001"
        if (preg_match('/^\d+\.0+$/', $value)) {
            $value = explode('.', $value)[0];
        }

        // Angka yang kehilangan nol di depan: pulihkan sampai panjang NISN
        if (self::NISN_LENGTH > 0 && preg_match('/^\d+$/', $value) && strlen($value) < self::NISN_LENGTH && strlen($value) >= self::NISN_LENGTH - 2) {
            $value = str_pad($value, self::NISN_LENGTH, '0', STR_PAD_LEFT);
        }

        return $value;
    }

    private function failed(string $message): array
    {
        return ['rows' => [], 'errors' => [$message], 'fixed' => 0];
    }
}
