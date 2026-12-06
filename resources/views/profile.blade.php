<x-layout :title="$pirate->username"><x-heading :title="$pirate->username" />
<div class="lower"><section class="card"><p>{{ $pirate->bio }}</p><p>Joined {{ $pirate->created_at->toFormattedDateString() }} · Global rank #{{ $position }}</p>
@if(auth()->id()===$pirate->id)<a class="button outline" href="{{ route('settings') }}">Edit profile</a>@endif
<x-section>Published theories</x-section>@forelse($records as $record)<x-theory :record="$record" />@empty<p>No published theories yet.</p>@endforelse<x-pager :items="$records" /></section>
<section class="wanted"><h2>WANTED</h2><span>DEAD OR ALIVE</span>
@if($pirate->avatar)<img src="{{ Storage::disk('public')->url($pirate->avatar) }}" alt="Avatar for {{ $pirate->username }}">@else<div class="compass">✥</div>@endif
<h3>{{ $pirate->username }}</h3><strong>฿ {{ number_format($pirate->bounty) }}</strong><p>{{ $pirate->rank() }}</p></section></div></x-layout>
