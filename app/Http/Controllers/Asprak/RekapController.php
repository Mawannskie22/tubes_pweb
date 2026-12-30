<?php

namespace App\Http\Controllers\Asprak;

use App\Actions\BuildGradeReport;
use App\Http\Controllers\Controller;
use App\Models\KelasPraktikum;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapController extends Controller
{
    public function index(Request $request, BuildGradeReport $build): View
    {
        $classes = KelasPraktikum::query()->assignedToAsprak($request->user())->with('mataKuliah')->orderBy('kode')->get();
        $kelas = $request->filled('kelas')
            ? $classes->firstWhere('id', $request->integer('kelas'))
            : $classes->first();
        abort_if($request->filled('kelas') && $kelas === null, 404);
        $report = $kelas ? $build->handle($kelas) : null;

        return view('lms.asprak.rekap.index', compact('classes', 'report'));
    }

    /**
     * [FITUR: EKSPOR CSV] Gunakan laporan BuildGradeReport yang sama dengan tabel, lalu tulis baris CSV langsung ke respons.
     */
    public function export(Request $request, KelasPraktikum $kelas, BuildGradeReport $build): StreamedResponse
    {
        $kelas = KelasPraktikum::query()->assignedToAsprak($request->user())->findOrFail($kelas->id);
        $report = $build->handle($kelas);

        return response()->streamDownload(function () use ($report): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            $headings = ['NIM', 'Praktikan', ...$report['items']->map(fn (array $item): string => $item['kind'].' - '.$item['title'])->all(), 'Rata-rata TP', 'Rata-rata TR', 'Rata-rata Kuis', 'Nilai akhir', 'Status'];
            fputcsv($output, array_map(self::safeCsvCell(...), $headings), ',', '"', '');

            foreach ($report['rows'] as $row) {
                $cells = [
                    $row['praktikan']->nim ?? '', $row['praktikan']->name,
                    ...$report['items']->map(fn (array $item): string => (string) ($row['scores'][$item['key']] ?? ''))->all(),
                    $row['categories']['TP'] ?? '', $row['categories']['TR'] ?? '', $row['categories']['Kuis'] ?? '',
                    $row['final'] ?? '', $row['final'] === null ? 'Belum lengkap' : 'Lengkap',
                ];
                fputcsv($output, array_map(self::safeCsvCell(...), $cells), ',', '"', '');
            }

            fclose($output);
        }, 'rekap-'.$kelas->kode.'-'.$kelas->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private static function safeCsvCell(string|int|float $value): string
    {
        $cell = (string) $value;

        return preg_match('/^[\s\x00-\x1f]*[=+@\-]/u', $cell) ? "'".$cell : $cell;
    }
}
