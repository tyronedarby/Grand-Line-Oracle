@props(['record'])
<article class="card theory"><div class="art" aria-hidden="true">✥</div><div>
    <div class="tag">{{ $record->category }} · {{ $record->status }}</div>
    <h3><a data-detail href="{{ $record->url() }}">{{ $record->title }}</a></h3><p>{{ $record->summary }}</p>
    <div class="meta"><span>By @if($record->author)<a href="{{ route('profile',$record->author) }}">{{ $record->author->username }}</a>@else Community archive @endif</span>
    <span><x-action :route="route('entries.action',[$record,'vote'])" aria-label="Upvote theory">▲ {{ $record->voters_count }}</x-action>
    <a class="button" href="{{ $record->url() }}#discussion" aria-label="Read comments">◯ {{ $record->comments_count }}</a>
    <x-action :route="route('entries.action',[$record,'bookmark'])" aria-label="Bookmark theory">♧</x-action></span></div>
</div></article>
