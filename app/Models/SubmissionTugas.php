<?php

namespace App\Models;

use Database\Factories\SubmissionTugasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tugas_praktikum_id', 'praktikan_id', 'attempt_number', 'repository_url', 'file_path', 'source_code', 'language', 'judge_status', 'judge_results', 'judge_error', 'judge_finished_at', 'nilai', 'feedback', 'reviewed_by', 'reviewed_at'])]
class SubmissionTugas extends Model
{
    /** @use HasFactory<SubmissionTugasFactory> */
    use HasFactory;

    protected $table = 'submission_tugas';

    /** @return BelongsTo<TugasPraktikum, $this> */
    public function tugas(): BelongsTo
    {
        return $this->belongsTo(TugasPraktikum::class, 'tugas_praktikum_id');
    }

    /** @return BelongsTo<User, $this> */
    public function praktikan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'praktikan_id');
    }

    protected function casts(): array
    {
        return ['attempt_number' => 'integer', 'nilai' => 'integer', 'judge_results' => 'array', 'judge_finished_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }
}
