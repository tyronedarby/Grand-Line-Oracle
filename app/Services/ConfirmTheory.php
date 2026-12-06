<?php

namespace App\Services;

use App\Models\Entry;
use App\Models\User;
use App\Notifications\TheoryConfirmed;
use Illuminate\Support\Facades\DB;

class ConfirmTheory
{
    public function run(int $entry, User $admin): bool
    {
        return DB::transaction(function () use ($entry, $admin) {
            $theory = Entry::publishedMemberTheories()->lockForUpdate()->findOrFail($entry);
            if ($theory->status === 'Confirmed') {
                return false;
            }
            abort_unless(in_array($theory->status, Entry::PENDING_THEORY_STATUSES, true), 409);

            $award = max(0, (int) config('bounty.confirmed_theory'));
            $author = User::lockForUpdate()->findOrFail($theory->author_id);
            $theory->update(['status' => 'Confirmed']);
            DB::table('theory_confirmations')->insert([
                'entry_id' => $theory->id, 'author_id' => $author->id, 'confirmed_by' => $admin->id,
                'bounty_awarded' => $award, 'confirmed_at' => now(),
            ]);
            $author->increment('bounty', $award);
            $author->notify(new TheoryConfirmed($theory, $award));

            return true;
        }, 3);
    }
}
