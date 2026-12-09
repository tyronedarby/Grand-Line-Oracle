<?php

namespace Tests\Feature;

use App\Models\Entry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    private function entry(string $section, array $fields = []): Entry
    {
        return Entry::create($fields + [
            'section' => $section, 'title' => 'Published '.$section, 'summary' => 'Public notes',
            'body' => 'Details of the discovery.', 'category' => 'Lore', 'status' => 'Public',
            'published_at' => now()->subMinute(),
        ]);
    }

    private function locations(): array
    {
        $response = $this->get('http://preview.test/sitemap.xml')
            ->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($response->streamedContent());
        $this->assertNotFalse($xml);
        $this->assertSame('urlset', $xml->getName());
        $this->assertSame('http://www.sitemaps.org/schemas/sitemap/0.9', $xml->getDocNamespaces()['']);

        return array_map(fn ($url) => (string) $url->loc, iterator_to_array($xml->children()->url, false));
    }

    public function test_only_public_guest_visible_pages_are_listed_under_the_production_domain(): void
    {
        Http::preventStrayRequests();

        $public = [
            $this->entry('theories', ['wiki_page_id' => 1584, 'wiki_page_title' => 'Nami & the weather']),
            $this->entry('predictions'),
            $this->entry('mysteries', ['wiki_page_id' => 1584, 'wiki_page_title' => 'Nami & the weather']),
            $this->entry('chapters'),
        ];
        $public[1]->market()->create(['state' => 'open', 'criteria' => 'Check the next release.', 'closes_at' => now()->addDay()]);
        $private = $this->entry('theories', ['is_public' => false, 'wiki_page_id' => 99, 'wiki_page_title' => 'Private reference']);
        $draft = $this->entry('predictions');
        $draft->market()->create(['state' => 'draft', 'criteria' => 'Draft', 'closes_at' => now()->addDay()]);
        $this->entry('chapters', ['published_at' => now()->addDay()]);
        $this->entry('theories', ['published_at' => null]);
        $this->entry('mysteries', ['spoiler_chapter' => 10, 'wiki_page_id' => 123, 'wiki_page_title' => 'Spoiler reference']);
        $this->entry('theories')->delete();

        $expected = ['/', '/wiki', '/theories', '/predictions', '/mysteries', '/chapters',
            ...array_map(fn (Entry $entry) => "/{$entry->section}/{$entry->id}", $public),
            '/wiki/articles/1584',
        ];
        $this->assertEqualsCanonicalizing(
            array_map(fn ($path) => 'https://grandlineoracle.com'.$path, $expected),
            $this->locations(),
        );
        $this->get('/wiki/articles/1584')->assertOk()->assertSeeText('Nami & the weather')
            ->assertSeeText($public[0]->title)->assertSeeText($public[2]->title)
            ->assertSee('https://onepiece.fandom.com/?curid=1584');
        $this->get('/wiki/articles/'.$private->wiki_page_id)->assertNotFound();
        $this->get('/wiki/articles/123')->assertNotFound();
        $this->assertStringContainsString('Sitemap: https://grandlineoracle.com/sitemap.xml', file_get_contents(public_path('robots.txt')));
    }

    public function test_new_publications_and_removals_are_reflected_without_rebuilding(): void
    {
        $prefix = 'https://grandlineoracle.com';
        $placeholder = $this->entry('theories', ['published_at' => null, 'wiki_page_id' => 99, 'wiki_page_title' => 'A source']);
        $postUrl = $prefix.'/theories/'.$placeholder->id;
        $sourceUrl = $prefix.'/wiki/articles/99';

        $this->assertNotContains($postUrl, $this->locations());
        $placeholder->update(['published_at' => now()]);
        $afterPublication = $this->locations();
        $this->assertContains($postUrl, $afterPublication);
        $this->assertContains($sourceUrl, $afterPublication);

        $placeholder->delete();
        $afterDeletion = $this->locations();
        $this->assertNotContains($postUrl, $afterDeletion);
        $this->assertNotContains($sourceUrl, $afterDeletion);
    }
}
