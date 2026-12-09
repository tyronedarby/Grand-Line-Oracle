<?php

namespace App\Services;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PublicCatalog
{
    public function __construct(private Request $request) {}

    public function preferences(): array
    {
        return $this->request->user()?->spoiler_preferences
            ?? $this->request->session()->get('spoilers', []);
    }

    public function entries(?string $section = null, ?array $preferences = null): Builder
    {
        return Entry::query()->visible($preferences ?? $this->preferences())
            ->when($section, fn ($q) => $q->where('section', $section),
                fn ($q) => $q->whereIn('section', array_keys(Entry::SECTIONS)));
    }

    public function wikiReferences(): Builder
    {
        return $this->entries(preferences: [])->where('wiki_page_id', '>', 0)->whereNotNull('wiki_page_title');
    }

    public function find(string $section, int $id): Entry
    {
        return $this->entries($section)->cards()->findOrFail($id);
    }

    public function rankings(): Builder
    {
        return User::where('suspended', false)->orderByDesc('bounty')->orderBy('id');
    }
}
