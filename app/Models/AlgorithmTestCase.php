<?php

namespace App\Models;

use Database\Factories\AlgorithmTestCaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tugas_praktikum_id', 'urutan', 'stdin', 'expected_output', 'poin', 'is_sample'])]
class AlgorithmTestCase extends Model
{
    /** @use HasFactory<AlgorithmTestCaseFactory> */
    use HasFactory;

    /** @return BelongsTo<TugasPraktikum, $this> */
    public function tugas(): BelongsTo
    {
        return $this->belongsTo(TugasPraktikum::class, 'tugas_praktikum_id');
    }

    protected function casts(): array
    {
        return ['urutan' => 'integer', 'poin' => 'integer', 'is_sample' => 'boolean'];
    }
}
