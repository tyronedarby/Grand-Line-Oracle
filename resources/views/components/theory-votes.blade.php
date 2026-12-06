@props(['record'])
<div class="theory-votes" role="group" aria-label="Theory votes">
    @foreach(['up' => $record->upvotes_count, 'down' => $record->downvotes_count] as $direction => $count)
        @php
            $label = $direction === 'up' ? 'Upvote' : 'Downvote';
            $selected = (int) $record->viewer_vote === ($direction === 'up' ? 1 : -1);
            $ownTheory = auth()->check() && auth()->id() === $record->author_id;
            $description = $label.' theory ('.$count.')';
        @endphp
        @guest
            <x-auth-link class="button theory-vote vote-{{ $direction }}" :aria-label="$description" :title="$description">
                <x-thumb :direction="$direction" /> {{ $count }}
            </x-auth-link>
        @else
            <form class="inline" method="post" action="{{ route('entries.action', [$record,'vote']) }}">
                @csrf
                @if($selected)<input type="hidden" name="remove" value="1">@endif
                <button type="submit" class="theory-vote vote-{{ $direction }}" name="direction" value="{{ $direction }}"
                    aria-label="{{ $description }}" aria-pressed="{{ $selected ? 'true' : 'false' }}" @disabled($ownTheory)
                    title="{{ $ownTheory ? 'You cannot vote on your own theory' : ($selected ? 'Remove your '.strtolower($label) : $description) }}">
                    <x-thumb :direction="$direction" /> {{ $count }}
                </button>
            </form>
        @endguest
    @endforeach
</div>
