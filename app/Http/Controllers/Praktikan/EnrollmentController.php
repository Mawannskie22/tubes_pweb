<?php

namespace App\Http\Controllers\Praktikan;

use App\Actions\ManageEnrollment;
use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    public function index(Request $request): View
    {
        $studentId = $request->user()->id;
        $classes = KelasPraktikum::query()->openForEnrollment()->with('mataKuliah:id,kode,nama')
            ->whereDoesntHave('enrollments', fn (Builder $query): Builder => $query->where('praktikan_id', $studentId)
                ->whereIn('status', [EnrollmentStatus::Pending->value, EnrollmentStatus::Approved->value]))
            ->orderByDesc('tahun_ajaran')->orderBy('semester')->orderBy('kode')->orderBy('id')
            ->paginate(10, pageName: 'kelas')->withQueryString();

        $enrollments = Enrollment::query()->with('kelasPraktikum.mataKuliah')
            ->where('praktikan_id', $studentId)->orderByDesc('updated_at')->orderByDesc('id')
            ->paginate(10, pageName: 'status')->withQueryString();

        return view('lms.praktikan.enrollment', compact('classes', 'enrollments'));
    }

    public function store(Request $request, ManageEnrollment $enrollments): RedirectResponse
    {
        $request->validate(
            ['kelas_praktikum_id' => ['required', 'integer', 'min:1']],
            ['kelas_praktikum_id' => 'Pilih kelas praktikum dari daftar.'],
        );

        $enrollments->register($request->integer('kelas_praktikum_id'), $request->user()->id);

        return redirect()->route('praktikan.enrollment.index')->with('status', 'Permintaan masuk kelas dikirim.');
    }
}
