<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    // ระบุชื่อตารางใหม่
    protected $table = 'emp_users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'google2fa_secret',
        'google2fa_enabled',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google2fa_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'google2fa_secret'  => 'encrypted',
            'google2fa_enabled' => 'boolean',
        ];
    }

    // Helper เช็กสถานะและสิทธิ์อย่างรวดเร็ว
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function hasRole(string|array $roles): bool
    {
        return in_array($this->role, (array) $roles, true);
    }
}