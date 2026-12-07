@props(['record'])
<article class="card"><div class="tag">{{ $record->category }} · {{ $record->status }}</div><h3>{{ $record->title }}</h3><p>{{ $record->summary }}</p>
    <a class="button outline" data-detail href="{{ $record->url() }}">Explore →</a>
</article>
