<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\PredictionEntry;
use App\Models\User;
use App\Services\PublicCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BrowseController
{
    public function __construct(private PublicCatalog $catalog) {}

    public function home()
    {
        $open = $this->catalog->entries('predictions')->whereHas('market', fn ($m) => $m->where('state', 'open')->where('closes_at', '>', now()));

        $stats = [
            'Published theories' => $this->catalog->entries('theories')->count(),
            'Active predictions' => (clone $open)->count(),
        ];
        if (Gate::allows('administer')) {
            $stats['Community pirates'] = $this->catalog->rankings()->count();
        }
        $stats['Mysteries explored'] = $this->catalog->entries('mysteries')->count();

        return view('home', [
            'stats' => $stats,
            'predictions' => $open->cards()->addSelect(['participation' => PredictionEntry::selectRaw('count(*)')->join('markets', 'markets.id', '=', 'prediction_entries.market_id')->whereColumn('markets.entry_id', 'entries.id')])->orderByDesc('participation')->latest('published_at')->limit(3)->get(),
            'theories' => $this->catalog->entries('theories')->cards()->topVoted()->latest('published_at')->limit(3)->get(),
            'pirates' => $this->catalog->rankings()->limit(5)->get(),
            'openMystery' => $this->catalog->entries('mysteries')->where('status', 'Unresolved')
                ->withCount('comments')->orderByDesc('comments_count')->latest('published_at')->orderByDesc('id')->first(),
            'latestChapter' => $this->catalog->entries('chapters')->latest('published_at')->orderByDesc('id')->first(),
        ]);
    }

    public function index(Request $request, string $section)
    {
        $request->validate(['q' => 'nullable|string|max:160', 'category' => 'nullable|string|max:80']);
        $entries = $this->catalog->entries($section);
        $categories = (clone $entries)->distinct()->orderBy('category')->pluck('category');
        $entries->cards();
        $sort = $section === 'theories' ? $request->query('sort') : null;
        if ($sort === 'discussed') {
            $entries->orderByDesc('comments_count');
        } elseif ($sort === 'votes') {
            $entries->topVoted();
        } else {
            $sort = 'newest';
        }

        return view('catalog.index', [
            'section' => $section, 'categories' => $categories,
            'sort' => $sort,
            'records' => $entries
                ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->q.'%'))
                ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
                ->latest('published_at')->orderByDesc('id')->paginate(12)->withQueryString(),
        ]);
    }

    public function show(Request $request, string $section, int $entry)
    {
        $record = $this->catalog->find($section, $entry);
        $comments = $record->comments()->with('user')->oldest('id')->paginate(20)->withQueryString();
        $history = [];
        if ($market = $record->market) {
            $keys = $market->answerKeys();
            $running = array_fill_keys($keys, 0);
            $pool = 0;
            foreach ($market->bets()->orderBy('id')->cursor() as $bet) {
                $pool += $bet->amount;
                $running[$keys[$bet->choice]] += $bet->amount;
                $history[] = [
                    'date' => $bet->created_at->toIso8601String(),
                    'shares' => array_map(fn ($amount) => round(100 * $amount / $pool), $running),
                ];
            }
        }
        $related = $this->catalog->entries()->where('category', $record->category)
            ->where('section', '!=', $section)->latest('published_at')->orderByDesc('id')->limit(3)->get(['id', 'section', 'title']);
        $hideWikiTitle = $this->catalog->preferences()['warnings'] ?? true;
        $data = compact('record', 'comments', 'history', 'related', 'hideWikiTitle');

        return $request->header('X-Oracle-Dialog') === 'detail'
            ? response()->view('catalog.detail', $data)->header('Vary', 'X-Oracle-Dialog')
            : response()->view('catalog.show', $data)->header('Vary', 'X-Oracle-Dialog');
    }

    public function rankings()
    {
        return view('leaderboard', ['pirates' => $this->catalog->rankings()->paginate(30)]);
    }

    public function profile(User $user)
    {
        abort_if($user->suspended, 404);

        return view('profile', [
            'pirate' => $user,
            'position' => 1 + $this->catalog->rankings()->where(fn ($q) => $q->where('bounty', '>', $user->bounty)
                ->orWhere(fn ($q) => $q->where('bounty', $user->bounty)->where('id', '<', $user->id)))->count(),
            'records' => $this->catalog->entries('theories')->cards()->where('author_id', $user->id)->latest('published_at')->paginate(10),
        ]);
    }

    public function search(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:160']);
        $term = trim((string) $request->string('q'));
        $records = $this->catalog->entries()->cards()->where(fn ($q) => $q->where('title', 'like', "%{$term}%")
            ->orWhere('summary', 'like', "%{$term}%"))->latest('published_at')->paginate(20)->withQueryString();
        if ($request->expectsJson()) {
            return response()->json($records->getCollection()->take(6)->map(fn (Entry $entry) => [
                'title' => $entry->title, 'section' => Entry::SECTIONS[$entry->section][1], 'url' => $entry->url(),
            ])->values());
        }

        return view('search', compact('term', 'records'));
    }
}
