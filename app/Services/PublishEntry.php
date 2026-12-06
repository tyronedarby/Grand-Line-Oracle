<?php

namespace App\Services;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PublishEntry
{
    public function __construct(private AttachEvidence $evidence) {}

    public function publish(User $author, array $data): Entry
    {
        return DB::transaction(function () use ($author, $data) {
            $entry = Entry::create(Arr::only($data, ['section', 'title', 'category', 'summary', 'body', 'spoiler_chapter']) + [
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
