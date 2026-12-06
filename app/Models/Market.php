<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Market extends Model
{
    public $timestamps = false;

    public const MAX_OPTIONS = 6;

    protected $fillable = ['state', 'closes_at', 'criteria', 'chapters', 'options'];

    protected $casts = ['closes_at' => 'datetime', 'options' => 'array'];

    public function entry()
    {
        return $this->belongsTo(Entry::class);
    }

    public function bets()
    {
        return $this->hasMany(PredictionEntry::class);
    }

    public function stakesByChoice()
    {
        return $this->bets()->select('market_id', 'choice')
            ->selectRaw('SUM(amount) as total')->groupBy('market_id', 'choice');
    }

    public function scopeWithPool(Builder $query): void
    {
        $query->with('stakesByChoice')->withCount('bets')->withSum('bets as pool', 'amount');
    }

    // Existing binary commitments store Yes as 1 and No as 0. Custom answers use their publication order.
    public function answerKeys(): array
    {
        return $this->options === null
            ? [1 => 'yes', 0 => 'no']
            : array_slice(range('a', 'z'), 0, count($this->options));
    }

    public function answers(): array
    {
        return array_combine($this->answerKeys(), $this->options ?? ['Yes', 'No']);
    }

    public function answerTotals(): array
    {
        $totals = $this->stakesByChoice->pluck('total', 'choice');

        return collect($this->answerKeys())
            ->mapWithKeys(fn ($key, $slot) => [$key => (int) $totals->get($slot, 0)])->all();
    }

    public function label(): string
    {
        return $this->state === 'open' && $this->closes_at->isPast() ? 'locked' : $this->state;
    }
}
