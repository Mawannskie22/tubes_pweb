<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ManageEnrollment;
use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    public function index(): View
    {
        $enrollments = Enrollment::query()->with(['kelasPraktikum.mataKuliah', 'praktikan:id,name,nim,email']);
        $pending = (clone $enrollments)->withStatus(EnrollmentStatus::Pending)
            ->orderBy('requested_at')->orderBy('id')->paginate(10, pageName: 'permintaan')->withQueryString();
        $history = $enrollments->where('status', '!=', EnrollmentStatus::Pending->value)
            ->orderByDesc('reviewed_at')->orderByDesc('id')->paginate(10, pageName: 'riwayat')->withQueryString();

        return view('lms.admin.enrollment', compact('pending', 'history'));
    }

    public function create(): View
    {
        $classes = KelasPraktikum::query()->openForEnrollment()->with('mataKuliah:id,kode,nama')
            ->orderByDesc('tahun_ajaran')->orderBy('semester')->orderBy('kode')->orderBy('id')->get();
        $students = User::query()->activePraktikan()->orderBy('name')->orderBy('id')
            ->get(['id', 'name', 'nim', 'email']);

        return view('lms.admin.enrollment.create', compact('classes', 'students'));
    }

    public function store(Request $request, ManageEnrollment $enrollments): RedirectResponse
    {
        $request->validate([
            'kelas_praktikum_id' => ['required', 'integer', 'min:1'],
            'praktikan_id' => ['required', 'integer', 'min:1'],
        ], [
            'kelas_praktikum_id' => 'Pilih kelas praktikum dari daftar.',
            'praktikan_id' => 'Pilih praktikan dari daftar.',
        ]);

        $enrollments->register($request->integer('kelas_praktikum_id'), $request->integer('praktikan_id'), $request->user());

        return redirect()->route('admin.enrollment.index')->with('status', 'Praktikan berhasil didaftarkan ke kelas.');
    }

    public function review(Enrollment $enrollment): View
    {
        $enrollment->load(['kelasPraktikum.mataKuliah', 'praktikan:id,name,nim,email,role,is_active', 'reviewer:id,name']);

        return view('lms.admin.enrollment.review', compact('enrollment'));
    }

    public function update(Request $request, Enrollment $enrollment, ManageEnrollment $enrollments): RedirectResponse
    {
        $data = $request->validate(
            [
                'status' => ['required', Rule::in([EnrollmentStatus::Approved->value, EnrollmentStatus::Rejected->value])],
                'request_version' => ['required', 'integer', 'min:1'],
            ],
            ['status' => 'Pilih Setujui atau Tolak.', 'request_version' => 'Muat ulang permintaan sebelum meninjau.'],
        );

        $approve = $data['status'] === EnrollmentStatus::Approved->value;
        $enrollments->review($enrollment, $request->user(), (int) $data['request_version'], $approve);

        return redirect()->route('admin.enrollment.index')
            ->with('status', $approve ? 'Permintaan disetujui. Praktikan terdaftar di kelas.' : 'Permintaan masuk kelas ditolak.');
    }
}
