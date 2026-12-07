<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublishEntryRequest;
use App\Models\Entry;
use App\Models\Market;
use App\Models\User;
use App\Services\ConfirmTheory;
use App\Services\PublishEntry;
use App\Services\SettleMarket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController
{
    public function index()
    {
        return view('admin', ['users' => User::count(), 'entries' => Entry::whereIn('section', array_keys(Entry::SECTIONS))->count(),
            'markets' => Market::with('entry')->whereHas('entry')->whereIn('state', ['open', 'locked'])->orderBy('closes_at')->get(),
            'suggestions' => DB::table('prediction_suggestions')->latest('id')->limit(20)->get()]);
    }

    public function store(PublishEntryRequest $request, PublishEntry $publisher)
    {
        $record = $publisher->publish($request->user(), $request->validated());

        return to_route('admin')->with('status', 'Published '.$record->title.'.');
    }

    public function reviewTheories()
    {
        $pendingTheories = Entry::publishedMemberTheories()->whereIn('status', Entry::PENDING_THEORY_STATUSES)
            ->with('author')->oldest('published_at')->orderBy('id')->paginate(10);

        return view('admin.theories', compact('pendingTheories'));
    }

    public function confirmTheory(Request $request, int $entry, ConfirmTheory $confirmation)
    {
        $confirmed = $confirmation->run($entry, $request->user());

        return back()->with('status', $confirmed ? 'Theory confirmed. The author has been notified.' : 'This theory was already confirmed.');
    }

    public function lock(Market $market)
    {
        $updated = Market::whereKey($market->id)->where('state', 'open')->update(['state' => 'locked']);
        abort_unless($updated, 409);

        return back()->with('status', 'Market locked.');
    }

    public function settle(Request $request, Market $market, SettleMarket $settlement)
    {
        $data = $request->validate(['outcome' => 'required|string|max:10', 'reason' => 'required|string|max:2000']);
        $settlement->run($market, $request->user(), $data['outcome'], $data['reason']);

        return back()->with('status', 'Market settled. Wallet transactions have been recorded.');
    }
}
