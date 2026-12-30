<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use Database\Factories\KelasPraktikumFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['mata_kuliah_id', 'kode', 'semester', 'tahun_ajaran', 'is_active', 'bobot_tp', 'bobot_tr', 'bobot_kuis'])]
class KelasPraktikum extends Model
{
    /** @use HasFactory<KelasPraktikumFactory> */
    use HasFactory;

    protected $table = 'kelas_praktikum';

    /** @return BelongsTo<MataKuliah, $this> */
    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }

    /**
     * [FITUR: PENUGASAN] Relasi banyak ke banyak antara kelas dan pengajar melalui tabel asisten_kelas_praktikum.
     *
     * @return BelongsToMany<User, $this>
     */
    public function asisten(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'asisten_kelas_praktikum', 'kelas_praktikum_id', 'user_id')
            ->orderBy('users.name')
            ->orderBy('users.id');
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** @param Builder<KelasPraktikum> $query */
    #[Scope]
    protected function openForEnrollment(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereRelation('mataKuliah', 'is_active', true);
    }

    /** @param Builder<KelasPraktikum> $query */
    #[Scope]
    /**
     * [FITUR: AKSES] Batasi kueri ke kelas tempat pengguna ditugaskan sebagai pengajar.
     */
    protected function assignedToAsprak(Builder $query, User $asprak): Builder
    {
        return $query->whereHas('asisten', fn (Builder $assistants): Builder => $assistants->whereKey($asprak->id));
    }

    /** @param Builder<KelasPraktikum> $query */
    #[Scope]
    /**
     * [FITUR: AKSES] Hanya pendaftaran berstatus Approved yang memberi akses ke konten kelas.
     */
    protected function enrolledByPraktikan(Builder $query, User $praktikan): Builder
    {
        return $query->whereHas('enrollments', fn (Builder $enrollments): Builder => $enrollments
            ->where('praktikan_id', $praktikan->id)->withStatus(EnrollmentStatus::Approved));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'mata_kuliah_id' => 'integer',
            'is_active' => 'boolean',
            'bobot_tp' => 'integer',
            'bobot_tr' => 'integer',
            'bobot_kuis' => 'integer',
        ];
    }
}
