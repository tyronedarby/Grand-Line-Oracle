<x-layout title="Password recovery">
    <section class="card account-form"><h1>{{ isset($token) ? 'Set a new password' : 'Recover your account' }}</h1>
        <p>Use an email address you can access to receive your reset link.</p>
        <form class="fields" method="post" action="{{ route(isset($token) ? 'password.update' : 'password.email') }}">@csrf
            <label>Email address<input name="email" type="email" value="{{ old('email',request()->query('email')) }}" required></label>
            @isset($token)<input type="hidden" name="token" value="{{ $token }}"><label>New password<input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="1024" required></label>@endisset
            <button class="gold">{{ isset($token) ? 'Save password' : 'Send reset link' }}</button>
        </form>
    </section>
</x-layout>
