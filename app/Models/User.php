<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Akun pegawai atau pemilik (UC-05). Akun dibuat pemilik (pegawai) atau lewat
 * perintah `php artisan lola:pemilik` (pemilik); tidak ada pendaftaran umum.
 *
 * @property UserRole $role
 * @property bool $active
 * @property bool $must_change_password
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $fillable = ['name', 'email', 'password', 'role', 'active', 'must_change_password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function isStaff(): bool
    {
        return $this->role === UserRole::Staff;
    }

    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    /**
     * Kata sandi sementara yang mudah dibacakan: tanpa huruf mirip (O/0, I/1), contoh KQ7M-P3XA.
     */
    public static function temporaryPassword(): string
    {
        $alphabet = 'ACDEFGHJKMNPQRTUVWXY34679';
        $pick = fn (): string => $alphabet[random_int(0, strlen($alphabet) - 1)];

        return implode('', array_map(fn () => $pick(), range(1, 4))).'-'.implode('', array_map(fn () => $pick(), range(1, 4)));
    }

    /**
     * Halaman pertama setelah login.
     */
    public function homeUrl(): string
    {
        return $this->isOwner() ? route('owner.revenue') : route('staff.schedule');
    }
}
