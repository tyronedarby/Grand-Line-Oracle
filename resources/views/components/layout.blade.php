@props(['title'=>'Home'])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="description" content="Explore Grand Line Oracle, a One Piece fan community for theories, predictions, mysteries and chapter discussions.">
    <title>{{ $title }} · Grand Line Oracle</title>
    {{ $head ?? '' }}
    <link rel="icon" type="image/svg+xml" sizes="any" href="{{ asset('favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/preview.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script type="module" src="{{ asset('js/app.js') }}"></script>
</head>
<body>
<a class="skip button" href="#main">Skip to content</a>
<header>
    <button class="icon menu" id="menu" aria-label="Menu" aria-controls="sidebar" aria-expanded="false">☰</button>
    <a class="brand" href="{{ route('home') }}"><span class="compass">✥</span><span>GRAND LINE <b>ORACLE</b><small>THE FAN COMMUNITY</small></span></a>
    <form class="global-search" action="{{ route('search') }}" role="search">
        <input name="q" type="search" placeholder="Search the Grand Line…" aria-label="Search" maxlength="160" value="{{ request()->routeIs('search') ? request()->query('q') : '' }}">
        <div id="quick-results" class="card" hidden aria-label="Matching public entries"></div>
    </form>
    <button class="icon" id="theme" aria-label="Toggle theme">☀</button>
    @guest
        <x-auth-link mode="login" class="button outline">Log in</x-auth-link>
        <x-auth-link mode="register" class="button gold">Join the adventure</x-auth-link>
    @else
        <a class="button outline" href="{{ route('wallet') }}">฿ {{ \App\Models\Wallet::formatBerries(auth()->user()->wallet->balance) }}</a>
        <a class="button gold account-name" href="{{ route('dashboard') }}">{{ auth()->user()->username }}</a>
    @endguest
</header>
<x-sidebar />
<main id="main" tabindex="-1">
    @if(session('status')) <p class="notice" role="status">{{ session('status') }}</p> @endif
    @if($errors->any())
        <div class="notice" role="alert">@foreach($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>
    @endif
    {{ $slot }}
    <footer>&copy; 2026 Grand Line Oracle · Unofficial fan project. Berries have no monetary value.
        <div>@foreach(['terms'=>'Terms','privacy'=>'Privacy','guidelines'=>'Community guidelines','contact'=>'Contact'] as $page=>$label)
            <a href="{{ route('policy',$page) }}">{{ $label }}</a>
        @endforeach · <a href="{{ route('preferences') }}">Spoiler preferences</a></div>
    </footer>
</main>
@guest
<dialog id="auth" aria-label="Account access"><button type="button" class="close icon" data-dismiss aria-label="Close">×</button>
    <div data-panel="prompt" class="auth-prompt"><h2>Ready to become a legend?</h2>
        <p>Join the Grand Line community to participate in predictions, share your theories, and build your bounty.</p>
        <ul><li>Receive 10,000 free virtual berries</li><li>Publish your own theories</li><li>Compete on global leaderboards</li><li>Create your own wanted poster</li></ul>
        <x-auth-link mode="register" class="button gold full">Create Free Account</x-auth-link>
        <x-auth-link mode="login" class="button outline full">Log In</x-auth-link>
        <button type="button" class="link full auth-guest" data-dismiss>Maybe later — continue browsing</button>
    </div>
    @foreach(['login','register'] as $authMode)
        <div data-panel="{{ $authMode }}" hidden><x-auth-form :mode="$authMode" prefix="modal-" /></div>
    @endforeach
</dialog>
@endguest
<dialog id="detail" aria-label="Community entry"><button class="close icon" data-dismiss aria-label="Close">×</button><div id="detailContent"></div></dialog>
</body>
</html>
