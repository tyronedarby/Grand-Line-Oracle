<x-layout>
    <section class="hero home-hero"><div><div class="eyebrow">THE NEXT ADVENTURE AWAITS</div>
        <h1>Every legend begins with a theory.</h1>
        <p>Explore the mysteries of the Grand Line. Share your discoveries, predict what comes next, and build your pirate legacy.</p>
        <a class="button gold" href="{{ route('entries.index','theories') }}">Explore theories →</a>
        @guest <x-auth-link mode="register" class="button outline">Become a legend</x-auth-link> @else <a class="button outline" href="{{ route('dashboard') }}">My dashboard</a> @endguest
        </div>
        <nav class="hero-archive" aria-label="Explore the archives">
            @foreach(['mysteries' => ['Open mystery', 'Browse mysteries', $openMystery], 'chapters' => ['Latest chapter discussion', 'Browse chapter discussions', $latestChapter]] as $section => [$label, $fallback, $entry])
                <a href="{{ $entry?->url() ?? route('entries.index', $section) }}">
                    <span class="archive-symbol" aria-hidden="true">{{ \App\Models\Entry::SECTIONS[$section][0] }}</span>
                    <span>@if($entry)<small>{{ $label }}</small>@endif<strong>{{ $entry?->title ?? $fallback }}</strong></span>
                    <span class="archive-arrow" aria-hidden="true">→</span>
                </a>
            @endforeach
        </nav>
    </section>
    <div class="stats">@foreach($stats as $name=>$value)<div class="stat"><span class="muted">{{ $name }}</span><strong>{{ number_format($value) }}</strong></div>@endforeach</div>
    <x-section :href="route('entries.index','predictions')">Trending predictions</x-section>
    <div class="market-grid">@forelse($predictions as $record)<x-market :record="$record" />@empty<p class="card empty">No open predictions yet.</p>@endforelse</div>
    <div class="lower"><div><x-section :href="route('entries.index','theories')">Popular theories</x-section>
        @forelse($theories as $record)<x-theory :record="$record" />@empty<p class="card empty">No theories published yet.</p>@endforelse
    </div><div><x-section :href="route('leaderboard')">Top pirates</x-section><x-ranking :pirates="$pirates" /></div></div>
    <section id="berries-and-bounty" aria-labelledby="berries-and-bounty-title">
        <div class="section-title"><h2 id="berries-and-bounty-title">How to earn berries and bounty</h2></div>
        <div class="card">
            <h3>Earn berries for your wallet</h3>
            <p>Berries are virtual currency you can spend on predictions. They have no cash value.</p>
            <ul>
                <li>Create an account to receive <strong>10,000 berries</strong>.</li>
                <li>Get a thumbs-up on your theory to earn <strong>1,000 berries</strong>. Each reader can earn you this reward once per theory.</li>
                <li>Pick the correct outcome in a prediction to earn a share of the berry pool. Your share depends on how much you committed compared with other winners.</li>
                <li>Any berries an administrator grants you appear in your wallet history.</li>
            </ul>

            <h3>Build your bounty</h3>
            <p>Bounty tracks your reputation and sets your pirate rank. You start at zero.</p>
            <ul>
                <li>A qualifying thumbs-up on your theory also earns <strong>10,000 bounty</strong>. Thumbs-downs have no effect on your bounty or wallet.</li>
                <li>When an administrator confirms your theory, you earn <strong>{{ number_format(max(0, (int) config('bounty.confirmed_theory'))) }} bounty</strong> once for that theory.</li>
            </ul>

            <h3>Move up from Rookie</h3>
            <p>Your rank updates automatically as your bounty grows. Five qualifying thumbs-ups take you from Rookie to Pirate.</p>
            <table>
                <thead><tr><th scope="col">Pirate rank</th><th scope="col">Minimum bounty</th></tr></thead>
                <tbody>
                    <tr><th scope="row">Rookie</th><td>0</td></tr>
                    <tr><th scope="row">Pirate</th><td>50,000</td></tr>
                    <tr><th scope="row">Captain</th><td>100,000</td></tr>
                    <tr><th scope="row">Supernova</th><td>500,000</td></tr>
                    <tr><th scope="row">Yonko Commander</th><td>1,000,000</td></tr>
                    <tr><th scope="row">Yonko</th><td>3,000,000</td></tr>
                    <tr><th scope="row">Pirate King</th><td>5,000,000</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</x-layout>
