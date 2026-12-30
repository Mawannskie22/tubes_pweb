<?php

namespace App\Actions\Admin;

use Illuminate\Validation\ValidationException;
use SplTempFileObject;

class ReadEnrollmentCsv
{
    public const COLUMNS = ['email', 'kode_mata_kuliah', 'kode_kelas', 'semester', 'tahun_ajaran'];

    public const MAX_ROWS = 500;

    /**
     * [FITUR: IMPOR CSV] Baca header dan baris berkas sebelum mencocokkannya dengan data kampus.
     *
     * @return list<array{line: int, fields: array<string, string>, errors: list<string>}>
     */
    public function handle(string $contents): array
    {
        if (! mb_check_encoding($contents, 'UTF-8') || str_contains($contents, "\0")) {
            throw ValidationException::withMessages(['csv' => 'Simpan file sebagai CSV UTF-8, lalu unggah ulang.']);
        }

        $contents = str_starts_with($contents, "\xEF\xBB\xBF") ? substr($contents, 3) : $contents;
        $contents = str_replace(["\r\n", "\r"], "\n", $contents);
        $stream = new SplTempFileObject;
        $stream->fwrite($contents);
        [$columns, $separator] = $this->readHeader($stream);

        $rows = [];
        $line = 1 + substr_count($contents, "\n", 0, $stream->ftell());

        while (! $stream->eof()) {
            $start = $stream->ftell();
            $record = $stream->fgetcsv($separator, '"', '');
            if ($record === false) {
                break;
            }

            $fields = array_map(static fn (?string $value): string => trim($value ?? ''), $record);
            if (array_filter($fields, static fn (string $value): bool => $value !== '') !== []) {
                if (count($rows) === self::MAX_ROWS) {
                    throw ValidationException::withMessages(['csv' => 'Satu file maksimal berisi '.self::MAX_ROWS.' baris data.']);
                }

                $matchingColumns = count($fields) === count($columns);
                $rows[] = [
                    'line' => $line,
                    'fields' => $matchingColumns ? array_combine($columns, $fields) : array_fill_keys(self::COLUMNS, ''),
                    'errors' => $matchingColumns ? [] : ['Jumlah kolom tidak sesuai header CSV.'],
                ];
            }

            $line += substr_count($contents, "\n", $start, $stream->ftell() - $start);
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['csv' => 'CSV belum berisi baris data.']);
        }

        return $rows;
    }

    /** @return array{list<string>, string} */
    private function readHeader(SplTempFileObject $stream): array
    {
        foreach ([',', ';'] as $separator) {
            $stream->rewind();
            $header = $stream->fgetcsv($separator, '"', '') ?: [];
            $columns = array_map(static fn (?string $column): string => strtolower(trim($column ?? '')), $header);

            if (count($columns) === count(self::COLUMNS) && array_diff(self::COLUMNS, $columns) === []) {
                return [$columns, $separator];
            }
        }

        throw ValidationException::withMessages(['csv' => 'Gunakan header CSV: '.implode(',', self::COLUMNS).'.']);
    }
}
