<x-layout title="My wallet"><x-heading title="My wallet">Virtual berries have no monetary value.</x-heading>
    <div class="stat">Balance<strong>฿ {{ number_format(auth()->user()->wallet->balance) }}</strong></div>
    <x-section>Transaction history</x-section><div class="card">@foreach($transactions as $transaction)
        <div class="rank"><strong>{{ number_format($transaction->amount) }}</strong> {{ ucfirst(str_replace('-',' ',$transaction->reference)) }} <span class="muted">{{ $transaction->created_at->toFormattedDateString() }}</span></div>
    @endforeach</div><x-pager :items="$transactions" /></x-layout>
