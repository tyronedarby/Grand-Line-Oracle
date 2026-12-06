<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Services\RegisterAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WikiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function signIn(): void
    {
        $this->actingAs(app(RegisterAccount::class)->create([
            'username' => 'Cartographer', 'email' => 'cartographer@example.test', 'password' => 'sail beyond the reef',
        ]));
    }

    private function entry(): array
    {
        return ['title' => 'A map fragment', 'body' => 'A marking on the map.', 'summary' => 'A chart clue.', 'category' => 'Lore'];
    }

    public function test_guests_can_search_and_cached_results_only_link_to_wiki_articles(): void
    {
        Http::fake(['https://onepiece.fandom.com/api.php*' => Http::response(['query' => ['prefixsearch' => [
            ['ns' => 0, 'title' => 'Nami', 'pageid' => 1584, 'url' => 'https://example.test'],
            ['ns' => 1, 'title' => 'Talk:Nami', 'pageid' => 10],
        ]]])]);
        $this->get('/wiki')->assertOk()->assertSeeText('Wiki titles and articles may reveal events');
        $this->get('/search?q=Nami')->assertOk()->assertSee(route('wiki', ['q' => 'Nami']));
        Http::assertNothingSent();
        $this->get('/wiki?q=Nami')->assertOk()->assertSeeText('Nami')->assertSee('https://onepiece.fandom.com/?curid=1584')->assertDontSee('Talk:Nami');
        $this->getJson('/wiki?q=Nami')->assertExactJson(['pages' => [['id' => 1584, 'title' => 'Nami', 'url' => 'https://onepiece.fandom.com/?curid=1584']]]);
        Http::assertSent(fn (Request $r) => $r['pssearch'] === 'Nami' && $r['list'] === 'prefixsearch' && (int) $r['psnamespace'] === 0);
        Http::assertSentCount(1);
    }

    public function test_no_matches_and_an_upstream_outage_are_distinct(): void
    {
        Http::fake(['https://onepiece.fandom.com/api.php*' => Http::sequence()
            ->push(['query' => ['prefixsearch' => []]])->push('', 503)->push(['error' => ['code' => 'readonly']])]);
        $this->get('/wiki?q=Unlisted')->assertOk()->assertSeeText('No wiki article titles matched');
        $this->get('/wiki?q=Sea')->assertStatus(503)->assertSeeText('Search directly on the One Piece Wiki');
        $this->getJson('/wiki?q=Sea')->assertStatus(503);
        $this->get('/theories')->assertOk();
    }

    public function test_publishing_stores_the_verified_source_and_respects_spoiler_preferences(): void
    {
        $this->signIn();
        Http::fake(['https://onepiece.fandom.com/api.php*' => Http::response(['query' => ['pages' => [
            ['ns' => 0, 'pageid' => 99, 'title' => 'Canonical Wiki Title'],
        ]]])]);
        $this->get('/theories/create')->assertOk()->assertSee('name="wiki_title"', false);
        $this->post('/theories', $this->entry() + ['wiki_title' => 'Article alias', 'wiki_page_id' => 12])->assertSessionHasNoErrors();
        Http::assertSent(fn (Request $r) => $r['titles'] === 'Article alias' && (int) $r['redirects'] === 1);
        $record = Entry::sole();
        $this->assertEquals(99, $record->wiki_page_id);
        $this->assertSame('Canonical Wiki Title', $record->wiki_page_title);
        $this->post('/logout');
        $this->get($record->url())->assertOk()->assertSee('https://onepiece.fandom.com/?curid=99')->assertDontSee('Canonical Wiki Title');
        $this->get($record->url(), ['X-Oracle-Dialog' => 'detail'])->assertOk()->assertSeeText('Read the cited One Piece Wiki article')->assertDontSee('Canonical Wiki Title');
        $this->post('/preferences', ['reader' => 'manga', 'warnings' => 0])->assertSessionHasNoErrors();
        $this->get($record->url())->assertOk()->assertSeeText('Canonical Wiki Title');
        Http::assertSentCount(1);
    }

    public function test_optional_source_can_be_removed_after_a_failed_verification(): void
    {
        $this->signIn();
        Http::fake(['https://onepiece.fandom.com/api.php*' => Http::sequence()
            ->push(['query' => ['pages' => [['missing' => true, 'ns' => 0, 'title' => 'Absent']]]])->push('', 503)]);
        $this->post('/mysteries', $this->entry() + ['wiki_title' => 'One|Two'])->assertSessionHasErrors('wiki_title');
        Http::assertNothingSent();
        $this->post('/mysteries', $this->entry() + ['wiki_title' => 'Absent'])->assertSessionHasErrors('wiki_title');
        $this->post('/mysteries', $this->entry() + ['wiki_title' => 'Unknown'])->assertSessionHasErrors('wiki_title');
        $this->assertDatabaseCount('entries', 0);
        $this->post('/mysteries', $this->entry() + ['wiki_page_id' => 777])->assertSessionHasNoErrors();
        $this->assertNull(Entry::sole()->wiki_page_id);
        Http::assertSentCount(2);
    }
}
