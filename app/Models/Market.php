<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Market extends Model
{
    public $timestamps = false;

    protected $fillable = ['state', 'closes_at', 'criteria'];

    protected $casts = ['closes_at' => 'datetime'];

    public function entry()
    {
        return $this->belongsTo(Entry::class);
    }

    public function bets()
    {
        return $this->hasMany(PredictionEntry::class);
    }

    public function scopeWithPool(Builder $query): void
    {
        $query->withCount('bets')->withSum('bets as pool', 'amount')
            ->withSum(['bets as yes_pool' => fn ($q) => $q->where('choice', true)], 'amount');
    }

    public function label(): string
    {
        return $this->state === 'open' && $this->closes_at->isPast() ? 'locked' : $this->state;
    }

    public function yesPercent(): ?int
    {
        return $this->pool ? (int) round(100 * $this->yes_pool / $this->pool) : null;
    }
}
