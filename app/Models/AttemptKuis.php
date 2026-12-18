<?php

namespace App\Models;

use Database\Factories\AttemptKuisFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kuis_id', 'praktikan_id', 'attempt_number', 'started_at', 'expires_at', 'submitted_at', 'answers', 'nilai'])]
class AttemptKuis extends Model
{
    /** @use HasFactory<AttemptKuisFactory> */
    use HasFactory;

    protected $table = 'attempt_kuis';

    /** @return BelongsTo<Kuis, $this> */
    public function kuis(): BelongsTo
    {
        return $this->belongsTo(Kuis::class);
    }

    /** @return BelongsTo<User, $this> */
    public function praktikan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'praktikan_id');
    }

    protected function casts(): array
    {
        return ['started_at' => 'immutable_datetime', 'expires_at' => 'immutable_datetime', 'submitted_at' => 'immutable_datetime', 'answers' => 'array', 'nilai' => 'integer', 'attempt_number' => 'integer'];
    }
}
