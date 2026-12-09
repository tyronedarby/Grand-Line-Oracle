<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Services\PublicCatalog;
use Generator;
use Symfony\Component\HttpFoundation\StreamedResponse;
use XMLWriter;

class SitemapController
{
    private const DOMAIN = 'https://grandlineoracle.com';

    public function __invoke(PublicCatalog $catalog): StreamedResponse
    {
        return response()->stream(function () use ($catalog) {
            $xml = new XMLWriter;
            $xml->openUri('php://output');
            $xml->setIndent(true);
            $xml->startDocument('1.0', 'UTF-8');
            $xml->startElement('urlset');
            $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

            foreach ($this->paths($catalog) as $path) {
                $xml->startElement('url');
                $xml->writeElement('loc', self::DOMAIN.$path);
                $xml->endElement();
            }

            $xml->endDocument();
            $xml->flush();
        }, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function paths(PublicCatalog $catalog): Generator
    {
        yield route('home', absolute: false);
        yield route('wiki', absolute: false);
        foreach (array_keys(Entry::SECTIONS) as $section) {
            yield route('entries.index', $section, false);
        }

        foreach ($catalog->entries(preferences: [])->select('id', 'section')->lazyById() as $entry) {
            yield route('entries.show', [$entry->section, $entry->id], false);
        }

        foreach ($catalog->wikiReferences()->select('wiki_page_id')->distinct()->lazyById(1000, 'wiki_page_id') as $reference) {
            yield route('wiki.articles.show', $reference->wiki_page_id, false);
        }
    }
}
