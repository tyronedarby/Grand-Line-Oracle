@props(['mode','prefix'=>''])
@php
    $register = $mode === 'register';
    $id = $prefix.$mode.'-';
    $returnTo = request()->routeIs('login','register') ? request()->query('return_to','') : request()->getRequestUri();
@endphp
<div class="center"><span class="compass">✥</span><h2>{{ $register ? 'Join the Adventure' : 'Welcome back, Captain' }}</h2>
    <p>{{ $register ? 'Start with 10,000 free virtual berries.' : 'Continue your journey.' }}</p></div>
<form class="fields" action="{{ route($mode) }}" method="post" data-account-form>
    @csrf
    <input type="hidden" name="return_to" value="{{ $returnTo }}">
    <div role="alert" data-errors></div>
    @if($register)
        <label for="{{ $id }}username">Username</label><input id="{{ $id }}username" name="username" value="{{ old('username') }}" autocomplete="username" minlength="3" maxlength="24" pattern="[A-Za-z0-9_]+" required data-username-url="{{ route('username.available') }}">
        <small class="muted" data-username-feedback aria-live="polite"></small>
        <label for="{{ $id }}email">Email address</label><input id="{{ $id }}email" name="email" value="{{ old('email') }}" type="email" autocomplete="email" maxlength="254" required>
    @else
        <label for="{{ $id }}identity">Username or email</label><input id="{{ $id }}identity" name="identity" value="{{ old('identity') }}" autocomplete="username" required>
    @endif
    <label for="{{ $id }}password">Password</label><input id="{{ $id }}password" name="password" type="password" minlength="{{ $register ? 8 : 1 }}" maxlength="1024" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" required>
    <button type="button" class="link" data-password>Show password</button>
    @if($register)
        <p class="tiny">Creating an account means you agree to the <a href="{{ route('policy','terms') }}">Terms</a> and <a href="{{ route('policy','privacy') }}">Privacy Policy</a>.</p>
    @else
        <label><input type="checkbox" name="remember" value="1"> Remember me</label><a class="link" href="{{ route('password.request') }}">Forgot password?</a>
    @endif
    <button class="gold full" type="submit">{{ $register ? 'Create account' : 'Log in' }}</button>
</form>
<x-auth-link :mode="$register ? 'login' : 'register'" class="button link full">{{ $register ? 'Already a pirate? Log in' : 'New here? Create account' }}</x-auth-link>
@if($prefix)<button class="link full" data-dismiss>Continue browsing</button>@else<a class="button link full" href="{{ route('home') }}">Continue browsing</a>@endif
