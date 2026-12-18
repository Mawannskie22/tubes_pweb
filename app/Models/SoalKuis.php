<?php

namespace App\Models;

use Database\Factories\SoalKuisFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kuis_id', 'urutan', 'pertanyaan', 'opsi', 'kunci', 'poin'])]
class SoalKuis extends Model
{
    /** @use HasFactory<SoalKuisFactory> */
    use HasFactory;

    protected $table = 'soal_kuis';

    /** @return BelongsTo<Kuis, $this> */
    public function kuis(): BelongsTo
    {
        return $this->belongsTo(Kuis::class);
    }

    protected function casts(): array
    {
        return ['opsi' => 'array', 'urutan' => 'integer', 'poin' => 'integer'];
    }
}
