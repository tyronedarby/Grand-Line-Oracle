<x-layout title="One Piece Wiki">
    <x-heading title="One Piece Wiki">Look up characters, places, crews and chapters. Wiki titles and articles may reveal events beyond your reading progress.</x-heading>
    <form class="filters" role="search" action="{{ route('wiki') }}">
        <input type="search" name="q" aria-label="Wiki article title" placeholder="Search by article title" value="{{ $term }}" maxlength="255" required>
        <button class="gold">Search wiki</button>
    </form>
    @if($unavailable)
        <p class="card">The wiki is temporarily unavailable. <a class="link" href="https://onepiece.fandom.com/wiki/Special:Search?query={{ rawurlencode($term) }}">Search directly on the One Piece Wiki →</a></p>
    @elseif($term !== '')
        @if($pages)
            <div class="card wiki-hits">
                @foreach($pages as $page)
                    <a href="{{ $page['url'] }}">{{ $page['title'] }} <span aria-hidden="true">↗</span></a>
                @endforeach
            </div>
        @else
            <p class="card empty">No wiki article titles matched “{{ $term }}”. Try a shorter name.</p>
        @endif
    @endif
</x-layout>
