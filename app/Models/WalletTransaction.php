<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['reference', 'amount'];
}
