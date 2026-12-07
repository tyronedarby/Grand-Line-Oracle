@php
    $profileUrl = route('profile', $pirate);
    $posterTitle = $pirate->username.'’s wanted poster';
@endphp
<x-layout :title="$pirate->username">
    <x-slot:head>
        <meta property="og:type" content="profile">
        <meta property="og:url" content="{{ $profileUrl }}">
        <meta property="og:title" content="{{ $posterTitle }}">
        <meta property="og:description" content="{{ $pirate->rank() }} with {{ number_format($pirate->bounty) }} bounty on Grand Line Oracle.">
    </x-slot:head>
    <x-heading :title="$pirate->username" />
<div class="lower"><section class="card"><p>{{ $pirate->bio }}</p><p>Joined {{ $pirate->created_at->toFormattedDateString() }} · Global rank #{{ $position }}</p>
@if(auth()->id()===$pirate->id)<a class="button outline" href="{{ route('settings') }}">Edit profile</a>@endif
<x-section>Published theories</x-section>@forelse($records as $record)<x-theory :record="$record" />@empty<p>No published theories yet.</p>@endforelse<x-pager :items="$records" /></section>
<div class="poster-panel">
    <section id="wanted-poster" class="wanted" aria-label="Wanted poster">
        <h2>WANTED</h2><span>DEAD OR ALIVE</span>
        @if($pirate->avatar)
            @php
                $avatarUrl = config('filesystems.disks.public.driver') === 'local'
                    ? asset('storage/'.$pirate->avatar)
                    : Storage::disk('public')->url($pirate->avatar);
            @endphp
            <img src="{{ $avatarUrl }}" alt="Avatar for {{ $pirate->username }}">
        @else
            <div class="compass" aria-hidden="true">✥</div>
        @endif
        <h3>{{ $pirate->username }}</h3>
        <strong>฿ {{ number_format($pirate->bounty) }}</strong>
        <p data-rank>{{ $pirate->rank() }}</p>
    </section>
    <div class="poster-share" data-poster-share data-title="{{ $posterTitle }}" data-filename="{{ $pirate->username_key }}-wanted.png">
        <div class="poster-share-actions">
            <button class="gold" type="button" data-share hidden>Share poster</button>
            <button class="outline" type="button" data-copy hidden>Copy link</button>
            <button class="outline" type="button" data-download hidden>Download PNG</button>
        </div>
        <label for="poster-link">Public poster link</label>
        <input id="poster-link" type="url" readonly value="{{ $profileUrl }}#wanted-poster">
        <p role="status"></p>
    </div>
</div>
</div>
</x-layout>
