<?php

namespace Database\Seeders;

use App\Models\Entry;
use Illuminate\Database\Seeder;

class DevelopmentSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 403);
        foreach ([
            'theories' => ['A map hidden in the tides', 'World lore', 'Unconfirmed'],
            'predictions' => ['Will the fictional voyage return to port?', 'Voyages', 'Public'],
            'mysteries' => ['The missing compass', 'Navigation', 'Unresolved'],
            'chapters' => ['Reading circle discussion', 'Reading circle', 'Public'],
            'crews' => ['The Lantern Crew', 'Exploration', 'Public'],
        ] as $section => [$title,$category,$status]) {
            $entry = Entry::firstOrCreate(['section' => $section, 'title' => $title], [
                'category' => $category, 'status' => $status, 'summary' => 'Fictional development fixture.',
                'body' => 'A fictional discussion for local interface testing.', 'published_at' => now(),
            ]);
            if ($section === 'predictions') {
                $entry->market()->firstOrCreate([], ['state' => 'open', 'criteria' => 'Use the fictional voyage log for this local fixture.', 'closes_at' => now()->addWeek()]);
            }
        }
    }
}
