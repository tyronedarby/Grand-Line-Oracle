@props(['mode','prefix'=>''])
@php
    $register = $mode === 'register';
    $id = $prefix.$mode.'-';
    $returnTo = request()->routeIs('login','register') ? request()->query('return_to','') : request()->getRequestUri();
@endphp
<div @class(['center', 'auth-register-heading' => $register])>@if($register)<span class="auth-wordmark">GRAND LINE ORACLE</span>@else<span class="compass">✥</span>@endif<h2>{{ $register ? 'Join the Adventure' : 'Welcome back, Captain' }}</h2>
    <p>{{ $register ? 'Your journey to becoming a legendary theorist starts here.' : 'Continue your journey.' }}</p></div>
<form @class(['fields', 'auth-register' => $register]) action="{{ route($mode) }}" method="post" data-account-form>
    @csrf
    <input type="hidden" name="return_to" value="{{ $returnTo }}">
    <div role="alert" data-errors></div>
    @if($register)
        <label for="{{ $id }}username">Username</label><input id="{{ $id }}username" name="username" value="{{ old('username') }}" placeholder="Choose your pirate name" autocomplete="username" minlength="3" maxlength="24" pattern="[A-Za-z0-9_]+" required data-username-url="{{ route('username.available') }}">
        <small class="muted" data-username-feedback aria-live="polite"></small>
        <label for="{{ $id }}email">Email address</label><input id="{{ $id }}email" name="email" value="{{ old('email') }}" placeholder="Enter your email" type="email" autocomplete="email" maxlength="254" required>
    @else
        <label for="{{ $id }}identity">Username or email</label><input id="{{ $id }}identity" name="identity" value="{{ old('identity') }}" autocomplete="username" required>
    @endif
    <label for="{{ $id }}password">Password</label><input id="{{ $id }}password" name="password" type="password" @if($register) placeholder="At least 8 characters" @endif minlength="{{ $register ? 8 : 1 }}" maxlength="1024" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" required>
    <button type="button" class="link" data-password>Show password</button>
    @if($register)
        <div class="auth-reward"><span aria-hidden="true">฿</span><div><strong>10,000 free berries</strong><br>Start your prediction journey.</div></div>
        <p class="auth-terms">By creating an account, you agree to the <a href="{{ route('policy','terms') }}">Terms of Service</a> and <a href="{{ route('policy','privacy') }}">Privacy Policy</a>.</p>
    @else
        <label><input type="checkbox" name="remember" value="1"> Remember me</label><a class="link" href="{{ route('password.request') }}">Forgot password?</a>
    @endif
    <button class="gold full" type="submit">{{ $register ? 'Create account' : 'Log in' }}</button>
</form>
<div @class(['auth-switch' => $register])><x-auth-link :mode="$register ? 'login' : 'register'" class="button link full">{{ $register ? 'Already a pirate? Log in' : 'New here? Create account' }}</x-auth-link></div>
@if($prefix)<button type="button" class="link full auth-guest" data-dismiss>Continue browsing as a guest</button>@else<a class="button link full auth-guest" href="{{ route('home') }}">Continue browsing as a guest</a>@endif
