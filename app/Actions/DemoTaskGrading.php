<?php

namespace App\Actions;

use App\Models\TugasPraktikum;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use RuntimeException;

class DemoTaskGrading
{
    public const SUM = 'TP 1 - Penjumlahan Dua Bilangan';

    public const MAXIMUM = 'TP 1 - Nilai Maksimum Array';

    public const COMPLEXITY = 'TR 1 - Analisis Kompleksitas';

    public const STACK = 'TR 1 - Laporan Implementasi Stack';

    public const SUM_SOURCE = 'penjumlahan.go';

    public const MAXIMUM_SOURCE = 'nilai-maksimum.cpp';

    private const ANSWERS = [
        self::SUM => ['AP-203', 'AP-A', 'Ganjil', 'kode', self::SUM_SOURCE],
        self::MAXIMUM => ['SD-204', 'SD-A', 'Genap', 'kode', self::MAXIMUM_SOURCE],
        self::COMPLEXITY => ['AP-203', 'AP-A', 'Ganjil', 'berkas', 'analisis-kompleksitas.pdf'],
        self::STACK => ['SD-204', 'SD-A', 'Genap', 'berkas', 'laporan-implementasi-stack.pdf'],
    ];

    public static function source(string $filename): string
    {
        return trim(File::get(resource_path('demo-answers/'.$filename)));
    }

    public static function matchesCode(TugasPraktikum $task, ?string $sourceCode): bool
    {
        if ($task->tipe_pengumpulan !== 'kode' || $sourceCode === null) {
            return false;
        }

        $answer = self::answerFor($task);

        return $answer !== null && trim(str_replace("\r\n", "\n", $sourceCode)) === self::source($answer);
    }

    public static function reportFeedback(TugasPraktikum $task, UploadedFile $file): ?string
    {
        $answer = self::answerFor($task);

        if ($answer === null || $file->getContent() !== File::get(resource_path('demo-answers/'.$answer))) {
            return null;
        }

        return match ($task->judul) {
            self::COMPLEXITY => 'Laporan mencakup analisis kompleksitas waktu dan ruang beserta contoh input dan hasil.',
            self::STACK => 'Laporan mencakup implementasi push, pop, top, dan pengujian stack kosong.',
            default => null,
        };
    }

    public static function output(TugasPraktikum $task, string $input): string
    {
        $tokens = preg_split('/\s+/', trim($input), flags: PREG_SPLIT_NO_EMPTY);
        $count = $task->judul === self::MAXIMUM ? filter_var(array_shift($tokens), FILTER_VALIDATE_INT) : 2;

        if ($count === false || $count < 1 || $count > 100 || count($tokens) !== $count) {
            throw new RuntimeException('Jumlah bilangan pada test case tidak valid.');
        }

        $options = $task->judul === self::MAXIMUM
            ? ['options' => ['min_range' => -2147483648, 'max_range' => 2147483647]]
            : [];
        $numbers = array_map(fn (string $value): int|false => filter_var($value, FILTER_VALIDATE_INT, $options), $tokens);

        if (in_array(false, $numbers, true)) {
            throw new RuntimeException('Test case harus berisi bilangan bulat yang valid.');
        }

        $output = match ($task->judul) {
            self::SUM => array_sum($numbers),
            self::MAXIMUM => max($numbers),
            default => throw new RuntimeException('Tugas ini tidak memiliki penilai lokal.'),
        };

        if (! is_int($output)) {
            throw new RuntimeException('Hasil test case berada di luar jangkauan bilangan bulat.');
        }

        return $output."\n";
    }

    private static function answerFor(TugasPraktikum $task): ?string
    {
        $answer = self::ANSWERS[$task->judul] ?? null;

        if ($answer === null || ! app()->environment(['local', 'testing']) || ! config('demo.local_grading')) {
            return null;
        }

        [$course, $classCode, $semester, $type, $filename] = $answer;
        $class = $task->kelasPraktikum;

        return $task->tipe_pengumpulan === $type && $class->kode === $classCode && $class->semester === $semester && $class->tahun_ajaran === '2026/2027' && $class->mataKuliah->kode === $course
            ? $filename
            : null;
    }
}
