<details data-wiki-picker data-url="{{ route('wiki') }}" @if(old('wiki_title') || $errors->has('wiki_title')) open @endif>
    <summary>Cite the One Piece Wiki (optional)</summary>
    <label>Wiki article title<input name="wiki_title" maxlength="255" value="{{ is_string(old('wiki_title')) ? old('wiki_title') : '' }}"></label>
    <p class="tiny">Enter an article title or search for one. Wiki results may contain spoilers.</p>
    <button class="outline" type="button" data-wiki-search hidden>Find article</button>
    <noscript><a class="link" href="{{ route('wiki') }}" target="_blank" rel="noopener">Look up a wiki title ↗</a></noscript>
    <p role="status" data-wiki-status></p>
    <div data-wiki-results></div>
</details>
