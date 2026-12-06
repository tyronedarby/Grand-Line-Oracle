<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublishEntryRequest;
use App\Models\Entry;
use App\Models\Market;
use App\Models\User;
use App\Services\PublicCatalog;
use App\Services\PublishEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ParticipationController
{
    public function __construct(private PublicCatalog $catalog) {}

    public function publish(PublishEntryRequest $request, PublishEntry $publisher)
    {
        $entry = $publisher->publish($request->user(), $request->validated());

        return to_route('entries.index', $entry->section)
            ->with('status', ucfirst(Entry::MEMBER_ENTRY_TYPES[$entry->section]).' published.');
    }

    public function comment(Request $request, string $section, int $entry)
    {
        $record = $this->catalog->find($section, $entry);
        $record->comments()->create($request->validate(['body' => 'required|string|max:3000']) + ['user_id' => $request->user()->id]);

        return redirect($record->url().'#discussion')->with('status', 'Comment posted.');
    }

    public function save(Request $request, int $entry, string $action)
    {
        if ($action === 'vote') {
            return $this->vote($request, $entry);
        }
        $table = $action === 'join' ? 'crew_members' : 'bookmarks';
        $record = $this->catalog->find($action === 'join' ? 'crews' : 'theories', $entry);
        $key = ['user_id' => $request->user()->id, 'entry_id' => $record->id];
        if ($request->boolean('remove')) {
            DB::table($table)->where($key)->delete();
        } else {
            DB::table($table)->insertOrIgnore($key);
        }

        return back()->with('status', match ($action) {
            'bookmark' => 'Bookmarks updated.','join' => 'Crew membership updated.',
        });
    }

    private function vote(Request $request, int $entry)
    {
        $record = $this->catalog->find('theories', $entry);
        abort_if($record->author_id === $request->user()->id, 403);

        $data = $request->validate(['direction' => ['sometimes', 'required', 'string', Rule::in(['up', 'down'])]]);
        $direction = ($data['direction'] ?? 'up') === 'up' ? 1 : -1;
        $key = ['entry_id' => $entry, 'user_id' => $request->user()->id];
        $votes = DB::table('theory_votes');
        if ($request->boolean('remove')) {
            $votes->where($key)->when(isset($data['direction']), fn ($query) => $query->where('direction', $direction))->delete();

            return back()->with('status', 'Vote removed.');
        }
        $votes->upsert([$key + ['direction' => $direction]], ['user_id', 'entry_id'], ['direction']);

        return back()->with('status', 'Vote saved.');
    }

    public function suggest(Request $request)
    {
        DB::table('prediction_suggestions')->insert($request->validate(['question' => 'required|string|min:8|max:200'])
            + ['user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);

        return to_route('entries.index', 'predictions')->with('status', 'Your suggestion was sent for review.');
    }

    public function predict(Request $request, int $entry)
    {
        $record = $this->catalog->find('predictions', $entry);
        $data = $request->validate(['choice' => ['required', 'string', Rule::in($record->market->answerKeys())], 'amount' => 'required|integer|min:1|max:1000000']);
        DB::transaction(function () use ($record, $request, $data) {
            User::lockForUpdate()->findOrFail($request->user()->id);
            $market = Market::lockForUpdate()->findOrFail($record->market->id);
            if ($market->label() !== 'open') {
                throw ValidationException::withMessages(['choice' => 'This prediction is closed.']);
            }
            $wallet = $request->user()->wallet()->lockForUpdate()->firstOrFail();
            if ($market->bets()->where('user_id', $request->user()->id)->exists()) {
                throw ValidationException::withMessages(['choice' => 'You have already entered this prediction.']);
            }
            if ($wallet->balance < $data['amount']) {
                throw ValidationException::withMessages(['amount' => 'Your wallet has insufficient berries.']);
            }
            $market->bets()->create(['choice' => array_flip($market->answerKeys())[$data['choice']], 'amount' => $data['amount'], 'user_id' => $request->user()->id]);
            $wallet->decrement('balance', $data['amount']);
            $wallet->transactions()->create(['reference' => 'commitment-'.$market->id, 'amount' => -$data['amount']]);
        }, 3);

        return redirect($record->url())->with('status', 'Your prediction was recorded.');
    }
}
