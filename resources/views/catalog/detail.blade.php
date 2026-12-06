<article data-entry-url="{{ $record->url() }}">
    <div class="tag">{{ $record->category }} · {{ $record->market?->label() ?? $record->status }}</div>
    <h2>{{ $record->title }}</h2>
    @if($record->author)<p>By <a class="link" href="{{ route('profile',$record->author) }}">{{ $record->author->username }}</a> · {{ $record->published_at->toFormattedDateString() }}</p>@endif
    <p>{{ $record->summary }}</p><div class="prose">{{ $record->body }}</div>
    @if($market = $record->market)
        <h3>Community sentiment</h3>
        @if(count($history))
            <div class="prob">{{ $market->yesPercent() }}% Yes</div>
            <div class="chart"><canvas data-history="{{ json_encode($history) }}" aria-label="Yes share of the committed pool over time"></canvas></div>
            <details><summary>Probability history</summary><ol>@foreach($history as $point)<li>{{ $point['date'] }} · {{ $point['yes'] }}% Yes</li>@endforeach</ol></details>
        @else <p>No predictions have been submitted yet.</p> @endif
        <h3>Resolution criteria</h3><p>{{ $market->criteria }}</p>@if($market->chapters)<p>Eligible chapters · {{ $market->chapters }}</p>@endif
        <p>{{ number_format($market->pool ?? 0) }} berries committed · {{ $market->bets_count }} participants · Closes {{ $market->closes_at->toDayDateTimeString() }} UTC</p>
        @if($market->outcome)<p>Result · {{ ucfirst($market->outcome) }}. {{ $market->resolution_note }}</p>@endif
        @if($market->label()==='open')
            @guest <div class="actions"><x-auth-link class="button yes">Predict Yes</x-auth-link><x-auth-link class="button no">Predict No</x-auth-link></div>
            @else
                @php($existing = $market->bets()->where('user_id',auth()->id())->first())
                @if($existing)<p>Your entry · {{ $existing->choice ? 'Yes' : 'No' }} · {{ number_format($existing->amount) }} berries</p>
                @else
                <form class="fields" id="commitment" action="{{ route('predictions.commit',$record) }}" method="post" data-estimate data-pool="{{ (int)$market->pool }}" data-yes="{{ (int)$market->yes_pool }}">@csrf
                    <label>Your prediction<select name="choice"><option value="yes">Yes</option><option value="no" @selected(request('choice')==='no')>No</option></select></label>
                    <label>Virtual berries<input type="number" name="amount" min="1" max="1000000" step="1" required></label>
                    <output aria-live="polite"></output><p class="tiny">Winners share the pool in proportion to their commitments. Estimates may change until close.</p>
                    <button class="gold">Confirm commitment</button>
                </form>
                @endif
            @endguest
        @endif
    @endif
    @if($record->section==='crews')
        <x-action class="gold" :route="route('entries.action',[$record,'join'])">Join crew</x-action>
    @endif
    <section id="discussion"><h3>Discussion</h3>
        @forelse($comments as $comment)<div class="comment"><strong>{{ $comment->user?->username ?? 'Former pirate' }}</strong><p class="prose">{{ $comment->body }}</p></div>
        @empty <p>No comments yet.</p> @endforelse
        <x-pager :items="$comments" />
        @guest <x-auth-link class="button gold">Join the discussion</x-auth-link>
        @else <form class="fields" action="{{ route('comments.store',[$record->section,$record]) }}" method="post">@csrf
            <label>Comment<textarea name="body" required maxlength="3000"></textarea></label><button class="gold">Post comment</button>
        </form> @endguest
    </section>
    @if($related->isNotEmpty())
        <section class="related-entries">
            <h3>More in {{ $record->category }}</h3>
            <ul>
                @foreach($related as $item)
                    <li><a href="{{ $item->url() }}">
                        <span><small>{{ \App\Models\Entry::SECTIONS[$item->section][1] }}</small>{{ $item->title }}</span>
                        <span aria-hidden="true">→</span>
                    </a></li>
                @endforeach
            </ul>
        </section>
    @endif
</article>
