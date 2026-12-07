<x-layout title="My wallet"><x-heading title="My wallet">Virtual berries have no monetary value.</x-heading>
    <div class="stat">Balance<strong>฿ {{ \App\Models\Wallet::formatBerries(auth()->user()->wallet->balance) }}</strong></div>
    <x-section>Transaction history</x-section><div class="card">@foreach($transactions as $transaction)
        <div class="rank"><strong>{{ \App\Models\Wallet::formatBerries($transaction->amount) }}</strong> {{ $transaction->label() }} <span class="muted">{{ $transaction->created_at->toFormattedDateString() }}</span></div>
    @endforeach</div><x-pager :items="$transactions" /></x-layout>
