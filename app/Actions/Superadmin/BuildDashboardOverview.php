<?php

namespace App\Actions\Superadmin;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\AttemptKuis;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\SubmissionTugas;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BuildDashboardOverview
{
    /**
     * [FITUR: DASHBOARD] Siapkan ringkasan pengajar dan kelas untuk Dosen Koordinator.
     *
     * @return array<string, mixed>
     */
    public function handle(): array
    {
        $activeClasses = KelasPraktikum::query()->where('is_active', true);
        $withoutActiveAssistant = (clone $activeClasses)->whereDoesntHave('asisten', fn (Builder $query): Builder => $query->activeAsprak());
        $withActiveAssistant = (clone $activeClasses)->whereHas('asisten', fn (Builder $query): Builder => $query->activeAsprak());

        $taskScores = SubmissionTugas::query()->whereNotNull('nilai')
            ->whereHas('tugas', fn (Builder $query): Builder => $query->published()
                ->whereHas('kelasPraktikum', fn (Builder $classQuery): Builder => $classQuery->where('is_active', true)))
            ->toBase()->selectRaw('count(*) as total, avg(nilai) as average')->first();

        $quizScores = AttemptKuis::query()->whereNotNull('nilai')->whereNotNull('submitted_at')
            ->whereHas('kuis', fn (Builder $query): Builder => $query->published()
                ->whereHas('kelasPraktikum', fn (Builder $classQuery): Builder => $classQuery->where('is_active', true)))
            ->toBase()->selectRaw('count(*) as total, avg(nilai) as average')->first();

        return [
            'activeClassCount' => (clone $activeClasses)->count(),
            'unassignedClassCount' => (clone $withoutActiveAssistant)->count(),
            'activeAssistantCount' => User::query()->activeAsprak()->count(),
            'activePractitionerCount' => User::query()->activePraktikan()->count(),
            'approvedEnrollmentCount' => Enrollment::query()->withStatus(EnrollmentStatus::Approved)
                ->whereHas('kelasPraktikum', fn (Builder $query): Builder => $query->where('is_active', true))->count(),
            'unassignedClasses' => $withoutActiveAssistant->with('mataKuliah:id,kode,nama')
                ->orderByDesc('tahun_ajaran')->orderBy('semester')->orderBy('kode')->orderBy('id')->limit(5)->get(),
            'assignedClasses' => $withActiveAssistant
                ->with(['mataKuliah:id,kode,nama', 'asisten' => fn (BelongsToMany $query): BelongsToMany => $query
                    ->where('users.role', UserRole::Asprak->value)->where('users.is_active', true)
                    ->select('users.id', 'users.name')])
                ->withCount(['enrollments as praktikan_terdaftar' => fn (Builder $query): Builder => $query->withStatus(EnrollmentStatus::Approved)])
                ->orderByDesc('tahun_ajaran')->orderBy('semester')->orderBy('kode')->orderBy('id')->limit(5)->get(),
            'gradedTaskCount' => (int) ($taskScores->total ?? 0),
            'averageTaskScore' => $taskScores?->average === null ? null : round((float) $taskScores->average, 1),
            'gradedQuizCount' => (int) ($quizScores->total ?? 0),
            'averageQuizScore' => $quizScores?->average === null ? null : round((float) $quizScores->average, 1),
        ];
    }
}
