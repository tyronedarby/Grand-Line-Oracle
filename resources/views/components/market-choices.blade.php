@props(['record', 'interactive' => true])
@php
    $market = $record->market;
    $totals = $market->answerTotals();
    $custom = $market->options !== null;
@endphp
<div @class(['actions', 'choice-list' => $custom])>
    @foreach($market->answers() as $key => $answer)
        @php
            $label = $answer.($market->pool ? ' '.round(100 * $totals[$key] / $market->pool).'%' : '');
            $class = 'button '.($custom ? 'outline' : $key);
            $destination = route('entries.show', [$record->section, $record, 'choice' => $key], false);
        @endphp
        @if(!$interactive || $market->label() !== 'open')
            <span class="{{ $class }}">{{ $label }}</span>
        @else
            @guest
                <x-auth-link :class="$class" :return-to="$destination">{{ $label }}</x-auth-link>
            @else
                <a class="{{ $class }}" href="{{ $destination }}#commitment">{{ $label }}</a>
            @endguest
        @endif
    @endforeach
</div>
