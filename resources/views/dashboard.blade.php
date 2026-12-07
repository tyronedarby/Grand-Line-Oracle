<x-layout title="Dashboard"><x-heading title="Welcome aboard, Captain.">{{ auth()->user()->username }} · {{ auth()->user()->rank() }}</x-heading>
    <div class="stats"><div class="stat"><a href="{{ route('wallet') }}">Virtual berries<strong>{{ \App\Models\Wallet::formatBerries(auth()->user()->wallet->balance) }}</strong></a></div>
    <div class="stat">Current bounty<strong>{{ number_format(auth()->user()->bounty) }}</strong></div>
    <div class="stat">My predictions<strong>{{ $predictions->count() }}</strong></div>
    <div class="stat">My theories<strong>{{ $records->count() }}</strong></div></div>
    <a class="button gold" href="{{ route('theories.create') }}">+ Create theory</a>
    <x-section>My theories</x-section>@forelse($records as $record)<x-theory :record="$record" />@empty<p class="card empty">Your published theories will appear here.</p>@endforelse
    <x-section>My predictions</x-section><div class="market-grid">@forelse($predictions as $record)<x-market :record="$record" />@empty<p class="card empty">Your predictions will appear here.</p>@endforelse</div>
</x-layout>
