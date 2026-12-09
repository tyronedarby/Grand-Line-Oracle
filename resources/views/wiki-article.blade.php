<x-layout :title="$title">
    <x-heading :title="$title">
        <a class="link" href="{{ route('wiki') }}">Back to One Piece Wiki search</a>
    </x-heading>
    <p class="card">
        <a class="link" href="{{ $sourceUrl }}">Read the original article on the One Piece Wiki ↗</a>
        The source may contain spoilers.
    </p>

    <x-section>Community posts that cite this article</x-section>
    @foreach($entries as $entry)
        <article class="card">
            <div class="tag">{{ \App\Models\Entry::SECTIONS[$entry->section][1] }}</div>
            <h3><a href="{{ $entry->url() }}">{{ $entry->title }}</a></h3>
            <p>{{ $entry->summary }}</p>
        </article>
    @endforeach
    <x-pager :items="$entries" />
</x-layout>
