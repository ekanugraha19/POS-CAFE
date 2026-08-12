<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone_number', 'profile_photo_path', 'role', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_PENGGUNA = 'pengguna';
    public const ROLE_DAPUR = 'dapur';
    public const ROLE_KASIR = 'kasir';

    /**
     * @return array<int, string>
     */
    public static function roles(): array
    {
        return [
            self::ROLE_PENGGUNA,
            self::ROLE_DAPUR,
            self::ROLE_KASIR,
            self::ROLE_ADMIN,
        ];
    }

    public static function roleLabel(string $role): string
    {
        return match ($role) {
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_DAPUR => 'Dapur',
            self::ROLE_PENGGUNA => 'Pelanggan',
            self::ROLE_KASIR => 'Kasir',
            default => ucfirst($role),
        };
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
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
