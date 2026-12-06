@props(['record'])
@php($market = $record->market)
<article class="card market">
    <div class="tag">{{ $record->category }} · {{ $market->label() }}</div>
    <h3><a data-detail href="{{ $record->url() }}">{{ $record->title }}</a></h3>
    @if($market->options === null)
        @php($yes = $market->pool ? round(100 * $market->answerTotals()['yes'] / $market->pool) : null)
        <div class="prob">{{ $yes === null ? '—' : $yes.'%' }} <small class="muted">{{ $yes === null ? 'No entries yet' : 'Yes' }}</small></div>
        <div @class(['bar','unpriced'=>$yes===null])><span style="width:{{ $yes ?? 0 }}%"></span></div>
    @endif
    @if($market->label()==='open' || $market->options !== null)
        <x-market-choices :record="$record" />
    @endif
    <div class="meta"><span>◷ {{ $market->closes_at->format('M j, H:i') }} UTC</span><span>{{ number_format($market->pool ?? 0) }} virtual berries · {{ $market->bets_count }} participants</span></div>
</article>
