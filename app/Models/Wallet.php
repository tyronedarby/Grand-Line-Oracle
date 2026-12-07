<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    protected $fillable = ['balance'];

    public static function formatBerries(int|string $amount): string
    {
        return preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', (string) $amount);
    }

    public function transactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }
}
