<?php

namespace App\Services;

use App\Exceptions\WikiUnavailable;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PublishEntry
{
    public function __construct(private AttachEvidence $evidence, private OnePieceWiki $wiki) {}

    public function publish(User $author, array $data): Entry
    {
        $source = null;
        if (($data['wiki_title'] ?? '') !== '') {
            try {
                $source = $this->wiki->resolve($data['wiki_title']);
            } catch (WikiUnavailable) {
                throw ValidationException::withMessages(['wiki_title' => 'The One Piece Wiki is unavailable. Try again later or clear the article title to publish without a source.']);
            }

            if ($source === null) {
                throw ValidationException::withMessages(['wiki_title' => 'That article could not be found. Choose a wiki search result or clear the article title.']);
            }
        }

        return DB::transaction(function () use ($author, $data, $source) {
            $entry = Entry::create(Arr::only($data, ['section', 'title', 'category', 'summary', 'body', 'spoiler_chapter']) + [
                'wiki_page_id' => $source['id'] ?? null,
                'wiki_page_title' => $source['title'] ?? null,
                'author_id' => $author->id,
                'published_at' => now(),
                'status' => match ($data['section']) {
                    'theories' => 'Unconfirmed',
                    'mysteries' => 'Unresolved',
                    default => 'Public',
                },
            ]);

            if ($entry->section === 'predictions') {
                $entry->market()->create(Arr::only($data, ['chapters', 'criteria', 'closes_at', 'options']) + ['state' => 'open']);
            }

            $this->evidence->attach($entry, $data['evidence'] ?? []);

            return $entry;
        });
    }
}
