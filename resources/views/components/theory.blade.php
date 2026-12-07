@props(['record'])
<article class="card theory"><div class="art" aria-hidden="true">✥</div><div>
    <div class="tag">{{ $record->category }} · {{ $record->status }}</div>
    <h3><a data-detail href="{{ $record->url() }}">{{ $record->title }}</a></h3><p>{{ $record->summary }}</p>
    <div class="meta"><span>By @if($record->author)<a href="{{ route('profile',$record->author) }}">{{ $record->author->username }}</a>@else Community archive @endif</span>
    <div class="theory-actions"><x-theory-votes :record="$record" />
    <a class="button theory-comments" href="{{ $record->url() }}#discussion" aria-label="Read comments"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-3.8-.8L4 20.5l1.3-4.4A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8.5 11.5h.01M12.5 11.5h.01M16.5 11.5h.01" stroke-width="2.5"/></svg> {{ $record->comments_count }}</a>
    <x-action :route="route('entries.action',[$record,'bookmark'])" aria-label="Bookmark theory">♧</x-action></div></div>
</div></article>
