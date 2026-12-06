<?php

namespace App\Services;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class VoteOnTheory
{
    private const BOUNTY = 10_000;

    private const BERRIES = 1_000;

    public function __construct(private PublicCatalog $catalog) {}

    public function record(User $voter, int $entryId, ?string $choice, bool $remove): void
    {
        DB::transaction(function () use ($voter, $entryId, $choice, $remove) {
            $theory = $this->catalog->entries('theories')->lockForUpdate()->findOrFail($entryId);
            abort_if($theory->author_id === $voter->id, 403);

            $key = ['entry_id' => $entryId, 'user_id' => $voter->id];
            $vote = DB::table('theory_votes')->where($key);
            $direction = $choice === 'down' ? -1 : 1;
            if ($remove) {
                $vote->when($choice !== null, fn ($query) => $query->where('direction', $direction))->delete();

                return;
            }
            if ((int) $vote->value('direction') === $direction) {
                return;
            }

            DB::table('theory_votes')->upsert([$key + ['direction' => $direction]], ['user_id', 'entry_id'], ['direction']);
            if ($direction === 1 && $theory->author_id !== null) {
                $this->rewardAuthor($theory, $voter);
            }
        }, 3);
    }

    private function rewardAuthor(Entry $theory, User $voter): void
    {
        $author = User::lockForUpdate()->findOrFail($theory->author_id);
        $wallet = $author->wallet()->lockForUpdate()->firstOrFail();
        // The ledger survives vote removal, so reapplying a thumbs-up cannot pay twice.
        $credit = $wallet->transactions()->firstOrCreate(
            ['reference' => 'theory-upvote-'.$theory->id.'-'.$voter->id],
            ['amount' => self::BERRIES],
        );
        if ($credit->wasRecentlyCreated) {
            $wallet->increment('balance', self::BERRIES);
            $author->increment('bounty', self::BOUNTY);
        }
    }
}
