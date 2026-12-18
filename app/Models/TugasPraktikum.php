<?php

namespace App\Models;

use Database\Factories\TugasPraktikumFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kelas_praktikum_id', 'judul', 'deskripsi', 'jenis', 'tipe_pengumpulan', 'tenggat_at'])]
class TugasPraktikum extends Model
{
    /** @use HasFactory<TugasPraktikumFactory> */
    use HasFactory;

    public const DEADLINE_TIMEZONE = 'Asia/Jakarta';

    protected $table = 'tugas_praktikum';

    /** @return BelongsTo<KelasPraktikum, $this> */
    public function kelasPraktikum(): BelongsTo
    {
        return $this->belongsTo(KelasPraktikum::class);
    }

    /** @return HasMany<SubmissionTugas, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(SubmissionTugas::class);
    }

    /** @return HasMany<AlgorithmTestCase, $this> */
    public function testCases(): HasMany
    {
        return $this->hasMany(AlgorithmTestCase::class)->orderBy('urutan');
    }

    public function programmingLanguage(): ?string
    {
        $courseCode = $this->kelasPraktikum->mataKuliah->kode;
        $language = config('judge0.course_languages.'.$courseCode);

        return is_string($language) ? $language : null;
    }

    /** @param Builder<TugasPraktikum> $query */
    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query->whereNotNull('published_at');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['tenggat_at' => 'immutable_datetime', 'published_at' => 'immutable_datetime'];
    }
}
