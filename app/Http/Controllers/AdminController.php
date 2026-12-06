<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\Market;
use App\Models\User;
use App\Services\SettleMarket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminController
{
    public function index()
    {
        return view('admin', ['users' => User::count(), 'entries' => Entry::count(),
            'markets' => Market::with('entry')->whereIn('state', ['open', 'locked'])->orderBy('closes_at')->get(),
            'suggestions' => DB::table('prediction_suggestions')->latest('id')->limit(20)->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'section' => ['required', Rule::in(array_keys(Entry::SECTIONS))], 'title' => 'required|string|max:180', 'category' => 'required|string|max:80',
            'body' => 'required|string|max:20000', 'summary' => 'required|string|max:500', 'spoiler_chapter' => 'nullable|integer|min:1',
            'criteria' => 'required_if:section,predictions|nullable|string|max:2000', 'chapters' => 'required_if:section,predictions|nullable|string|max:80',
            'closes_at' => 'required_if:section,predictions|nullable|date|after:now',
        ]);
        $record = DB::transaction(function () use ($request, $data) {
            $entry = Entry::create($request->only(['section', 'title', 'category', 'body', 'summary', 'spoiler_chapter'])
                + ['status' => match ($data['section']) {
                    'theories' => 'Unconfirmed','mysteries' => 'Unresolved',default => 'Public',
                }, 'author_id' => $request->user()->id, 'published_at' => now()]);
            if ($entry->section === 'predictions') {
                $market = $entry->market()->make(['state' => 'open', 'closes_at' => $data['closes_at'], 'criteria' => $data['criteria']]);
                $market->chapters = $data['chapters'];
                $market->save();
            }

            return $entry;
        });

        return to_route('admin')->with('status', 'Published '.$record->title.'.');
    }

    public function lock(Market $market)
    {
        $updated = Market::whereKey($market->id)->where('state', 'open')->update(['state' => 'locked']);
        abort_unless($updated, 409);

        return back()->with('status', 'Market locked.');
    }

    public function settle(Request $request, Market $market, SettleMarket $settlement)
    {
        $data = $request->validate(['outcome' => 'required|in:yes,no,cancel', 'reason' => 'required|string|max:2000']);
        $settlement->run($market, $request->user(), $data['outcome'], $data['reason']);

        return back()->with('status', 'Market settled. Wallet transactions have been recorded.');
    }
}
