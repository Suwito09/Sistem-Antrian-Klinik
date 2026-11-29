<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = ['admin', 'petugas', 'pasien'];

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $attributes = ['role' => 'pasien', 'is_active' => true];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool { return $this->role === 'admin' && $this->is_active; }
    public function isPetugas(): bool { return in_array($this->role, ['petugas', 'admin'], true) && $this->is_active; }
    public function isPasien(): bool { return $this->role === 'pasien' && $this->is_active; }

    public function antrians(): HasMany { return $this->hasMany(Antrian::class); }
}
