<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMINISTRATOR = 'administrator';

    protected $fillable = ['username', 'email', 'password', 'bio', 'avatar', 'spoiler_preferences'];

    protected $hidden = ['password', 'remember_token', 'email', 'spoiler_preferences'];

    protected $casts = ['password' => 'hashed', 'spoiler_preferences' => 'array', 'suspended' => 'boolean'];

    public function setUsernameAttribute(string $value): void
    {
        $this->attributes['username'] = $value;
        $this->attributes['username_key'] = Str::lower($value);
    }

    public function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = Str::lower(trim($value));
    }

    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }

    public function rank(): string
    {
        return match (true) {
            $this->bounty >= 5_000_000 => 'Pirate King',
            $this->bounty >= 3_000_000 => 'Yonko',
            $this->bounty >= 1_000_000 => 'Yonko Commander',
            $this->bounty >= 500_000 => 'Supernova',
            $this->bounty >= 100_000 => 'Captain',
            $this->bounty >= 50_000 => 'Pirate',
            default => 'Rookie',
        };
    }
}
