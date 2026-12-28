<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'is_active', 'can_manage'])]
#[Hidden(['password', 'remember_token', 'nik', 'nik_hash'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $attributes = ['role' => 'warga', 'can_manage' => false, 'is_active' => true];

    public function awaitingApproval(): bool
    {
        // Akun lama dan akun yang dibuat pengelola tidak berasal dari pendaftaran mandiri.
        return $this->nik_hash !== null && $this->approved_at === null;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'nik' => 'encrypted',
            'approved_at' => 'datetime',
            'password' => 'hashed', 'can_manage' => 'boolean', 'is_active' => 'boolean',
        ];
    }
}
