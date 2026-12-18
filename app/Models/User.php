<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['is_active' => true];

    /** @param Builder<User> $query */
    #[Scope]
    protected function activeAsprak(Builder $query): Builder
    {
        return $query->where('role', UserRole::Asprak->value)->where('is_active', true);
    }

    /** @param Builder<User> $query */
    #[Scope]
    protected function activePraktikan(Builder $query): Builder
    {
        return $query->where('role', UserRole::Praktikan->value)->where('is_active', true);
    }

    /** @return BelongsToMany<KelasPraktikum, $this> */
    public function kelasDiajar(): BelongsToMany
    {
        return $this->belongsToMany(KelasPraktikum::class, 'asisten_kelas_praktikum', 'user_id', 'kelas_praktikum_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }
}
