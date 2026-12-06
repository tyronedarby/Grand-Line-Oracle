<aside id="sidebar">
    <p class="eyebrow">DISCOVER</p>
    <nav aria-label="Discover">
        <a href="{{ route('home') }}" @class(['active'=>request()->routeIs('home')])><i>⌂</i>Home</a>
        @foreach(\App\Models\Entry::SECTIONS as $key=>[$icon,$label])
            <a href="{{ route('entries.index',$key) }}" @class(['active'=>request()->segment(1)===$key])><i>{{ $icon }}</i>{{ $label }}</a>
        @endforeach
        <a href="{{ route('wiki') }}" @class(['active'=>request()->routeIs('wiki')])><i aria-hidden="true">⚓</i>One Piece Wiki</a>
        <a href="{{ route('leaderboard') }}" @class(['active'=>request()->routeIs('leaderboard')])><i>♜</i>Leaderboard</a>
        <a href="{{ auth()->check() ? route('bookmarks') : route('login',['return_to'=>'/bookmarks']) }}" @guest data-auth="prompt" @endguest><i>♧</i>Bookmarks</a>
        <a class="mobile-search" href="{{ route('search') }}"><i>⌕</i>Search</a>
    </nav>
    @guest
        <div class="side-card"><span class="compass">✥</span><h3>Make your mark.</h3>
            <p>Share your theories and earn your place among the legends.</p><x-auth-link mode="register" class="button gold full">Join free</x-auth-link>
        </div>
    @else
        <div class="side-card"><span class="tag">{{ auth()->user()->rank() }}</span><h3>฿ {{ number_format(auth()->user()->bounty) }}</h3><p>Current bounty</p></div>
        <nav aria-label="Your account">
            @foreach(['dashboard'=>'Dashboard','wallet'=>'My wallet','notifications'=>'Notifications','settings'=>'Settings'] as $key=>$label)
                <a href="{{ route($key) }}">{{ $label }}</a>
            @endforeach
            <a href="{{ route('profile',auth()->user()) }}">My profile</a>
            @can('administer')<a href="{{ route('admin') }}">Administration</a>@endcan
        </nav>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="link">Log out</button></form>
    @endguest
    <p class="tiny">Unofficial fan project<br>Not affiliated with One Piece.</p>
</aside>
