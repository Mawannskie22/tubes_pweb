<?php

namespace App\Models;

use Database\Factories\MateriPraktikumFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kelas_praktikum_id', 'judul', 'deskripsi'])]
class MateriPraktikum extends Model
{
    /** @use HasFactory<MateriPraktikumFactory> */
    use HasFactory;

    protected $table = 'materi_praktikum';

    /** @return BelongsTo<KelasPraktikum, $this> */
    public function kelasPraktikum(): BelongsTo
    {
        return $this->belongsTo(KelasPraktikum::class);
    }

    /** @param Builder<MateriPraktikum> $query */
    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query->whereNotNull('published_at');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['published_at' => 'immutable_datetime'];
    }
}
