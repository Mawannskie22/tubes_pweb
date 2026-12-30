<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\HelpRequest;
use App\Models\KelasPraktikum;
use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * [FITUR: DASHBOARD] Hitung akun, kelas, pendaftaran dan laporan bantuan yang belum selesai.
     */
    public function __invoke(): View
    {
        $activeAccountsByRole = User::query()->where('is_active', true)
            ->whereIn('role', [UserRole::Asprak->value, UserRole::Praktikan->value])
            ->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');
        $activeClasses = KelasPraktikum::query()->where('is_active', true);
        $enrollmentsByStatus = Enrollment::query()
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('lms.admin.dashboard', [
            'activeAccountsByRole' => $activeAccountsByRole,
            'activeAccountCount' => (int) $activeAccountsByRole->sum(),
            'openHelpCount' => HelpRequest::query()->whereNull('resolved_at')->count(),
            'courseCount' => MataKuliah::query()->count(),
            'activeClassCount' => (clone $activeClasses)->count(),
            'pendingEnrollmentCount' => (int) $enrollmentsByStatus->get(EnrollmentStatus::Pending->value, 0),
            'approvedEnrollmentCount' => (int) $enrollmentsByStatus->get(EnrollmentStatus::Approved->value, 0),
            'recentClasses' => $activeClasses->with(['mataKuliah:id,nama', 'asisten:id,name,role,is_active'])
                ->withCount(['enrollments as praktikan_terdaftar' => fn (Builder $query): Builder => $query->withStatus(EnrollmentStatus::Approved)])
                ->orderByDesc('updated_at')->orderByDesc('id')->limit(5)->get(),
        ]);
    }
}
