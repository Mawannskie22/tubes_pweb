<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\KelasPraktikum;
use App\Models\Kuis;
use App\Models\MateriPraktikum;
use App\Models\SubmissionTugas;
use App\Models\TugasPraktikum;
use App\Models\User;

class AcademicOverview
{
    /**
     * [FITUR: DASHBOARD] Batasi agenda ke kelas yang diajar atau diikuti. Asprak melihat kiriman tanpa nilai, Praktikan melihat miliknya.
     */
    public function forUser(User $user): array
    {
        $teaching = $user->role === UserRole::Asprak;
        $classes = KelasPraktikum::query()
            ->when($teaching, fn ($query) => $query->assignedToAsprak($user),
                fn ($query) => $query->enrolledByPraktikan($user))
            ->with(['mataKuliah', 'asisten' => fn ($query) => $query->activeAsprak()])
            ->orderBy('kode')->get();
        $ids = $classes->modelKeys();
        $tasks = TugasPraktikum::query()->published()->whereIn('kelas_praktikum_id', $ids)
            ->where('tenggat_at', '>=', now())->with('kelasPraktikum.mataKuliah')
            ->when(! $teaching, fn ($query) => $query->withCount([
                'submissions' => fn ($attempt) => $attempt->where('praktikan_id', $user->id),
            ])->orderBy('submissions_count'))
            ->orderBy('tenggat_at')->get();
        $quizzes = Kuis::query()->published()->whereIn('kelas_praktikum_id', $ids)
            ->where('selesai_at', '>', now())->orderBy('selesai_at')->with('kelasPraktikum')->get();
        $materials = MateriPraktikum::query()->published()->whereIn('kelas_praktikum_id', $ids)
            ->latest('published_at')->with('kelasPraktikum')->get();
        $work = SubmissionTugas::query()->whereHas('tugas', fn ($query) => $query->whereIn('kelas_praktikum_id', $ids))
            ->with(['praktikan', 'tugas.kelasPraktikum'])->latest();
        if ($teaching) {
            $work->whereNull('nilai');
        } else {
            $work->where('praktikan_id', $user->id)->whereHas('tugas', fn ($query) => $query->published());
        }

        return compact('classes', 'tasks', 'quizzes', 'materials', 'teaching') + [
            'workCount' => $work->count(),
            'recentWork' => $work->limit(6)->get(),
            'requests' => $teaching ? collect() : Enrollment::query()->where('praktikan_id', $user->id)
                ->whereIn('status', ['pending', 'rejected'])->with('kelasPraktikum.mataKuliah')->get(),
        ];
    }
}
