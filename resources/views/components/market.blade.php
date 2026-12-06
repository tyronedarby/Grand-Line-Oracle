@props(['record'])
@php($market = $record->market)
@php($yes = $market->yesPercent())
<article class="card market">
    <div class="tag">{{ $record->category }} · {{ $market->label() }}</div>
    <h3><a data-detail href="{{ $record->url() }}">{{ $record->title }}</a></h3>
    <div class="prob">{{ $yes === null ? '—' : $yes.'%' }} <small class="muted">{{ $yes === null ? 'No entries yet' : 'Yes' }}</small></div>
    <div @class(['bar','unpriced'=>$yes===null])><span style="width:{{ $yes ?? 0 }}%"></span></div>
    @if($market->label()==='open')
        <div class="actions">@foreach(['yes','no'] as $choice)
            @php($label = ucfirst($choice).($yes === null ? '' : ' '.($choice === 'yes' ? $yes : 100-$yes).'%'))
            @guest <x-auth-link :class="'button '.$choice" :return-to="route('entries.show',[$record->section,$record,'choice'=>$choice],false)">{{ $label }}</x-auth-link>
            @else <a class="button {{ $choice }}" href="{{ $record->url() }}?choice={{ $choice }}#commitment">{{ $label }}</a> @endguest
        @endforeach</div>
    @endif
    <div class="meta"><span>◷ {{ $market->closes_at->format('M j, H:i') }} UTC</span><span>{{ number_format($market->pool ?? 0) }} virtual berries · {{ $market->bets_count }} participants</span></div>
</article>
