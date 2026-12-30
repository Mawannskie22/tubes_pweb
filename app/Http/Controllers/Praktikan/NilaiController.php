<?php

namespace App\Http\Controllers\Praktikan;

use App\Actions\BuildGradeReport;
use App\Http\Controllers\Controller;
use App\Models\KelasPraktikum;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NilaiController extends Controller
{
    /**
     * [FITUR: REKAP NILAI] Tampilkan hasil dan umpan balik milik Praktikan untuk kelas yang dipilih.
     */
    public function index(Request $request, BuildGradeReport $build): View
    {
        $classes = KelasPraktikum::query()->enrolledByPraktikan($request->user())->with('mataKuliah')->orderBy('kode')->get();
        $kelas = $request->filled('kelas')
            ? $classes->firstWhere('id', $request->integer('kelas'))
            : $classes->first();
        abort_if($request->filled('kelas') && $kelas === null, 404);
        $report = $kelas ? $build->handle($kelas, $request->user()) : null;

        return view('lms.praktikan.nilai.index', compact('classes', 'report'));
    }
}
