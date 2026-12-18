<?php

namespace App\Models;

use Database\Factories\KuisFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kelas_praktikum_id', 'judul', 'deskripsi', 'mulai_at', 'selesai_at', 'durasi_menit', 'max_attempts', 'published_at'])]
class Kuis extends Model
{
    /** @use HasFactory<KuisFactory> */
    use HasFactory;

    public const TIMEZONE = 'Asia/Jakarta';

    protected $table = 'kuis';

    /** @return BelongsTo<KelasPraktikum, $this> */
    public function kelasPraktikum(): BelongsTo
    {
        return $this->belongsTo(KelasPraktikum::class);
    }

    /** @return HasMany<SoalKuis, $this> */
    public function soal(): HasMany
    {
        return $this->hasMany(SoalKuis::class)->orderBy('urutan');
    }

    /** @return HasMany<AttemptKuis, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(AttemptKuis::class);
    }

    /** @param Builder<Kuis> $query */
    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query->whereNotNull('published_at');
    }

    protected function casts(): array
    {
        return ['mulai_at' => 'immutable_datetime', 'selesai_at' => 'immutable_datetime', 'published_at' => 'immutable_datetime', 'durasi_menit' => 'integer', 'max_attempts' => 'integer'];
    }
}
