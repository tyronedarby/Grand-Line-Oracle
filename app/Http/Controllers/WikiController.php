<?php

namespace App\Http\Controllers;

use App\Exceptions\WikiUnavailable;
use App\Services\OnePieceWiki;
use App\Services\PublicCatalog;
use Illuminate\Http\Request;

class WikiController
{
    public function show(int $page, PublicCatalog $catalog)
    {
        $citations = $catalog->wikiReferences()->where('wiki_page_id', $page)->latest('id');
        $title = (clone $citations)->value('wiki_page_title');
        abort_if($title === null, 404);

        return view('wiki-article', [
            'title' => $title,
            'sourceUrl' => OnePieceWiki::articleUrl($page),
            'entries' => $citations->paginate(20),
        ]);
    }

    public function __invoke(Request $request, OnePieceWiki $wiki)
    {
        $request->validate(['q' => 'nullable|string|max:255']);
        $term = trim((string) $request->string('q'));
        $pages = [];
        $unavailable = false;
        if ($term !== '') {
            try {
                $pages = $wiki->search($term);
            } catch (WikiUnavailable) {
                $unavailable = true;
            }
        }

        $status = $unavailable ? 503 : 200;

        return $request->expectsJson()
            ? response()->json(['pages' => $pages], $status)
            : response()->view('wiki', compact('term', 'pages', 'unavailable'), $status);
    }
}
