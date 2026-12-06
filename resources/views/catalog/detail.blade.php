<article data-entry-url="{{ $record->url() }}">
    <div class="tag">{{ $record->category }} · {{ $record->market?->label() ?? $record->status }}</div>
    <h2>{{ $record->title }}</h2>
    @if($record->author)<p>By <a class="link" href="{{ route('profile',$record->author) }}">{{ $record->author->username }}</a> · {{ $record->published_at->toFormattedDateString() }}</p>@endif
    <p>{{ $record->summary }}</p><div class="prose">{{ $record->body }}</div>
    @if($record->section === 'theories')<x-theory-votes :record="$record" />@endif
    @can('administer')
        @if($record->section === 'theories' && $record->author_id && in_array($record->status, \App\Models\Entry::PENDING_THEORY_STATUSES, true))
            <x-confirm-theory :theory="$record" />
        @endif
    @endcan
    @if($record->wiki_page_id)
        <section><h3>Wiki source</h3>
            <a class="link" href="{{ \App\Services\OnePieceWiki::articleUrl($record->wiki_page_id) }}" target="_blank" rel="noopener noreferrer">{{ $hideWikiTitle ? 'Read the cited One Piece Wiki article' : $record->wiki_page_title }} ↗</a>
            <p class="tiny">Wiki articles may contain spoilers.</p>
        </section>
    @endif
    <x-entry-evidence :record="$record" />
    @if($market = $record->market)
        @php
            $existing = auth()->check() ? $market->bets()->where('user_id', auth()->id())->first() : null;
            $answers = $market->answers();
            $totals = $market->answerTotals();
            $chartAnswers = $market->options === null ? ['yes' => 'Yes'] : $answers;
        @endphp
        <h3>Community sentiment</h3>
        @if(count($history))
            @if($market->options === null)<div class="prob">{{ round(100 * $totals['yes'] / $market->pool) }}% Yes</div>@endif
            <div class="chart"><canvas data-history="{{ json_encode($history) }}" data-answers="{{ json_encode($chartAnswers) }}" aria-label="Share of committed berries over time"></canvas></div>
            <details><summary>Probability history</summary><ol>
                @foreach($history as $point)
                    <li>{{ $point['date'] }} @foreach($chartAnswers as $key => $answer) · {{ $answer }} {{ $point['shares'][$key] }}% @endforeach</li>
                @endforeach
            </ol></details>
        @else <p>No predictions have been submitted yet.</p> @endif
        <h3>Resolution criteria</h3><p>{{ $market->criteria }}</p>@if($market->chapters)<p>Eligible chapters · {{ $market->chapters }}</p>@endif
        <p>{{ number_format($market->pool ?? 0) }} berries committed · {{ $market->bets_count }} participants · Closes {{ $market->closes_at->toDayDateTimeString() }} UTC</p>
        @if($market->outcome)<p>Result · {{ $market->outcome === 'cancel' ? 'Cancelled' : $answers[$market->outcome] }}. {{ $market->resolution_note }}</p>@endif
        @if($existing)
            <p>Your entry · {{ $answers[$market->answerKeys()[$existing->choice]] }} · {{ number_format($existing->amount) }} berries</p>
        @endif
        @if($market->options !== null && ($existing || $market->label() !== 'open'))
            <x-market-choices :record="$record" :interactive="false" />
        @endif
        @if($market->label()==='open')
            @guest
                <x-market-choices :record="$record" />
            @else
                @unless($existing)
                <form class="fields" id="commitment" action="{{ route('predictions.commit',$record) }}" method="post" data-estimate data-pool="{{ (int)$market->pool }}">@csrf
                    @if($market->options !== null)
                        <fieldset class="prediction-answers"><legend>Your prediction</legend>
                            @foreach($answers as $key => $answer)
                                <label><input type="radio" name="choice" value="{{ $key }}" data-stake="{{ $totals[$key] }}"
                                    @checked(old('choice', request('choice')) === $key) required>
                                    <span>{{ $answer }}</span>
                                    @if($market->pool)<small>{{ round(100 * $totals[$key] / $market->pool) }}%</small>@endif
                                </label>
                            @endforeach
                        </fieldset>
                    @else
                        <label>Your prediction<select name="choice" required>
                            @foreach($answers as $key => $answer)
                                <option value="{{ $key }}" data-stake="{{ $totals[$key] }}" @selected(old('choice', request('choice')) === $key)>{{ $answer }}</option>
                            @endforeach
                        </select></label>
                    @endif
                    <label>Virtual berries<input type="number" name="amount" min="1" max="1000000" step="1" required></label>
                    <output aria-live="polite"></output><p class="tiny">Winners share the pool in proportion to their commitments. Estimates may change until close.</p>
                    <button class="gold">Confirm commitment</button>
                </form>
                @endunless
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
