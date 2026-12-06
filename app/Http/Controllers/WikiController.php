<?php

namespace App\Http\Controllers;

use App\Exceptions\WikiUnavailable;
use App\Services\OnePieceWiki;
use Illuminate\Http\Request;

class WikiController
{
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
