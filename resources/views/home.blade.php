<x-layout>
    <section class="hero"><div class="eyebrow">THE NEXT ADVENTURE AWAITS</div>
        <h1>Every legend begins with a theory.</h1>
        <p>Explore the mysteries of the Grand Line. Share your discoveries, predict what comes next, and build your pirate legacy.</p>
        <a class="button gold" href="{{ route('entries.index','theories') }}">Explore theories →</a>
        @guest <x-auth-link mode="register" class="button outline">Become a legend</x-auth-link> @else <a class="button outline" href="{{ route('dashboard') }}">My dashboard</a> @endguest
    </section>
    <div class="stats">@foreach($stats as $name=>$value)<div class="stat"><span class="muted">{{ $name }}</span><strong>{{ number_format($value) }}</strong></div>@endforeach</div>
    <x-section :href="route('entries.index','predictions')">Trending predictions</x-section>
    <div class="market-grid">@forelse($predictions as $record)<x-market :record="$record" />@empty<p class="card empty">No open predictions yet.</p>@endforelse</div>
    <div class="lower"><div><x-section :href="route('entries.index','theories')">Popular theories</x-section>
        @forelse($theories as $record)<x-theory :record="$record" />@empty<p class="card empty">No theories published yet.</p>@endforelse
    </div><div><x-section :href="route('leaderboard')">Top pirates</x-section><x-ranking :pirates="$pirates" /></div></div>
</x-layout>
