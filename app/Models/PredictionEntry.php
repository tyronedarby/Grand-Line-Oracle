<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PredictionEntry extends Model
{
    public function market()
    {
        return $this->belongsTo(Market::class);
    }

    protected $fillable = ['user_id', 'amount', 'choice'];

    protected $casts = ['choice' => 'integer'];
}
