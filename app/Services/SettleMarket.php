<?php

namespace App\Services;

use App\Models\Market;
use App\Models\User;
use App\Models\Wallet;
use Brick\Math\BigInteger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SettleMarket
{
    public function run(Market $market, User $admin, string $outcome, string $reason): void
    {
        DB::transaction(function () use ($market, $admin, $outcome, $reason) {
            $market = Market::lockForUpdate()->findOrFail($market->id);
            if ($market->label() !== 'locked') {
                throw ValidationException::withMessages(['market' => 'Lock an open market before settling it.']);
            }
            $slot = array_search($outcome, $market->answerKeys(), true);
            if ($slot === false && $outcome !== 'cancel') {
                throw ValidationException::withMessages(['outcome' => 'Choose one of this prediction’s answers or cancel the market.']);
            }

            $bets = $market->bets()->orderBy('user_id')->get();
            $winners = $bets->filter(fn ($bet) => $bet->choice === $slot);
            $winningPool = $winners->sum('amount');
            $refund = $outcome === 'cancel' || $winningPool === 0;
            $pool = BigInteger::of($bets->sum('amount'));
            $allocated = $cumulativeStake = 0;
            foreach (($refund ? $bets : $winners) as $bet) {
                if ($refund) {
                    $amount = $bet->amount;
                } else {
                    // A cumulative floor distributes every berry in stable account-ID order.
                    $cumulativeStake += $bet->amount;
                    $throughHere = $pool->multipliedBy($cumulativeStake)->quotient($winningPool)->toInt();
                    $amount = $throughHere - $allocated;
                    $allocated = $throughHere;
                }
                $wallet = Wallet::where('user_id', $bet->user_id)->lockForUpdate()->firstOrFail();
                $wallet->increment('balance', $amount);
                $reference = ($refund ? 'refund-' : 'payout-').$market->id;
                $wallet->transactions()->create(['reference' => $reference, 'amount' => $amount]);
            }
            $market->forceFill(['state' => $refund ? 'cancelled' : 'resolved', 'outcome' => $refund ? 'cancel' : $outcome,
                'resolved_by' => $admin->id, 'resolved_at' => now(), 'resolution_note' => $reason])->save();
        }, 3);
    }
}
