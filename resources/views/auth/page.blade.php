<x-layout :title="$mode === 'login' ? 'Log in' : 'Register'">
    <section class="card account-form"><x-auth-form :mode="$mode" /></section>
</x-layout>
