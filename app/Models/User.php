<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class User extends Authenticatable implements FilamentUser, HasAvatar
{
    const CREATED_AT = 'createdAt';

    const UPDATED_AT = null;

    protected $primaryKey = 'userId';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['name', 'email', 'phone', 'password', 'role', 'isActive'];

    protected $hidden = ['password'];

    protected $casts = ['isActive' => 'boolean', 'password' => 'hashed'];

    protected static function booted(): void
    {
        static::creating(fn (self $u) => $u->userId ??= (string) Str::ulid());
    }

    /** Skema v2 tidak memiliki kolom remember_token. */
    public function getRememberTokenName()
    {
        return '';
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isActive && $this->role === $panel->getId();
    }

    /** Avatar lokal. Bawaan Filament mengirim nama pengguna ke ui-avatars.com. */
    public function getFilamentAvatarUrl(): ?string
    {
        return 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" fill="#eef3ff"/><text x="20" y="25" text-anchor="middle" font-family="Poppins,sans-serif" font-size="14" font-weight="600" fill="#1045c5">'.e($this->inisial()).'</text></svg>');
    }

    public function inisial(): string
    {
        return collect(explode(' ', $this->name))->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->implode('');
    }

    /** Halaman awal per peran (AUT-05, D1). */
    public function beranda(): string
    {
        return match ($this->role) {
            'admin' => '/admin',
            'designer' => '/designer',
            default => route('katalog'),
        };
    }
}
