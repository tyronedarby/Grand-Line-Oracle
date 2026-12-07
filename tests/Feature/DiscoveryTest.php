<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscoveryTest extends TestCase
{
    use RefreshDatabase;

    private function entry(string $section, string $title, array $fields = []): Entry
    {
        return Entry::create($fields + [
            'section' => $section, 'title' => $title, 'category' => 'Navigation',
            'status' => 'Unresolved', 'summary' => 'Reader notes.', 'body' => 'A community entry.',
            'published_at' => now()->subDay(),
        ]);
    }

    public function test_retired_crews_are_excluded_from_routes_and_search(): void
    {
        $crew = $this->entry('crews', 'Lantern crew');
        $this->get('/crews')->assertNotFound();
        $this->get('/crews/'.$crew->id)->assertNotFound();
        $this->post('/entries/'.$crew->id.'/join')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSeeText('Pirate Crews');
        $this->get('/search?q=Lantern')->assertOk()->assertDontSeeText($crew->title);
        $this->getJson('/search?q=Lantern')->assertExactJson([]);
    }

    public function test_home_and_related_links_respect_reader_visibility(): void
    {
        $this->get('/')->assertOk()->assertSeeText('Browse chapter discussions');
        $chapter = $this->entry('chapters', 'Reading the charts', ['published_at' => now()->subHour()]);
        $mystery = $this->entry('mysteries', 'The missing map');
        $mystery->comments()->create(['body' => 'Where does the line end?']);
        $this->entry('mysteries', 'A quieter mystery', ['published_at' => now()]);
        $this->entry('mysteries', 'A solved riddle', ['status' => 'Resolved']);
        $hidden = $this->entry('chapters', 'Protected discovery', ['spoiler_chapter' => 15, 'published_at' => now()]);
        $private = $this->entry('chapters', 'Private reading circle', ['is_public' => false]);
        $theory = $this->entry('theories', 'The navigator’s theory');

        $this->get('/')->assertOk()->assertSeeText($chapter->title)->assertSeeText($mystery->title)
            ->assertDontSeeText('A quieter mystery')->assertDontSeeText('A solved riddle')->assertDontSeeText($hidden->title);
        foreach ([[], ['X-Oracle-Dialog' => 'detail']] as $headers) {
            $this->get($theory->url(), $headers)->assertOk()->assertSeeText('More in Navigation')
                ->assertSee($chapter->url())->assertDontSeeText($hidden->title)->assertDontSeeText($private->title);
        }
        $this->post('/preferences', ['reader' => 'manga', 'chapter' => 15, 'warnings' => 1]);
        $this->get('/')->assertSeeText($hidden->title);
    }

    public function test_theory_votes_can_be_switched_and_removed_and_rank_by_net_votes(): void
    {
        $theory = $this->entry('theories', 'The newest map', ['published_at' => now()]);
        $neutral = $this->entry('theories', 'An older map');
        $vote = route('entries.action', [$theory, 'vote']);

        $this->get($theory->url())->assertOk()->assertSee('Upvote theory (0)')->assertSee('Downvote theory (0)');
        $this->post($vote, ['direction' => 'down'])->assertRedirect('/login');
        $member = app(\App\Services\RegisterAccount::class)->create([
            'username' => 'MapReader', 'email' => 'reader@example.test', 'password' => 'find the oldest map',
        ]);
        $this->actingAs($member);
        $this->post($vote, ['direction' => 'invalid'])->assertSessionHasErrors('direction');
        $this->post($vote, ['direction' => 'up'])->assertRedirect();
        $this->post($vote, ['direction' => 'down'])->assertRedirect();
        $this->post($vote, ['direction' => 'down'])->assertRedirect();
        $this->assertDatabaseCount('theory_votes', 1);
        $this->get('/theories?sort=votes')->assertOk()->assertSeeInOrder([$neutral->title, $theory->title])
            ->assertSee('Upvote theory (0)')->assertSee('Downvote theory (1)');
        $this->get($theory->url(), ['X-Oracle-Dialog' => 'detail'])->assertSee('aria-label="Downvote theory (1)" aria-pressed="true"', false);
        $this->post($vote, ['direction' => 'down', 'remove' => 1])->assertRedirect();
        $this->assertDatabaseCount('theory_votes', 0);
    }

    public function test_theory_sorting_combines_with_category_and_search(): void
    {
        $discussed = $this->entry('theories', 'Compass debate');
        $voted = $this->entry('theories', 'Compass bearings', ['published_at' => now()]);
        $this->entry('theories', 'Compass elsewhere', ['category' => 'Characters']);
        $this->entry('theories', 'The anchor');
        $discussed->comments()->create(['body' => 'What about true north?']);
        $voted->voters()->attach(User::factory()->create()->id);

        $base = '/theories?category=Navigation&q=Compass';
        $this->get($base.'&sort=discussed')->assertSeeInOrder([$discussed->title, $voted->title])
            ->assertDontSeeText('Compass elsewhere')->assertDontSeeText('The anchor');
        foreach (['votes', 'newest'] as $sort) {
            $this->get($base.'&sort='.$sort)->assertSeeInOrder([$voted->title, $discussed->title]);
        }
    }
}
