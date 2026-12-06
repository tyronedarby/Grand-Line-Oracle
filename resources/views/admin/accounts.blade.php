<x-layout title="Manage accounts">
    <x-heading title="Manage accounts"><a class="link" href="{{ route('admin') }}">Back to administration</a></x-heading>
    <form class="filters" method="get" action="{{ route('admin.accounts') }}">
        <input type="search" name="q" aria-label="Search by username" placeholder="Search by username" maxlength="24" value="{{ $search }}">
        <select name="status" aria-label="Account status">
            <option value="">All accounts</option>
            <option value="active" @selected($status === 'active')>Active</option>
            <option value="frozen" @selected($status === 'frozen')>Frozen</option>
        </select>
        <button class="gold">Search</button>
    </form>
    @forelse($accounts as $account)
        <article class="card">
            <h3>{{ $account->username }}</h3>
            <p>{{ ucfirst($account->role) }} · {{ $account->suspended ? 'Frozen' : 'Active' }}</p>
            <form method="post" action="{{ route('admin.accounts.update', $account) }}">
                @csrf
                @if($account->is(auth()->user()))
                    <p>Freezing your own account signs you out. Another active administrator can unfreeze it here.</p>
                @endif
                <button class="outline" name="status" value="{{ $account->suspended ? 'active' : 'frozen' }}" aria-label="{{ $account->suspended ? 'Unfreeze' : 'Freeze' }} {{ $account->username }}">
                    {{ $account->suspended ? 'Unfreeze account' : 'Freeze account' }}
                </button>
            </form>
        </article>
    @empty
        <p class="card empty">No accounts match your search.</p>
    @endforelse
    <x-pager :items="$accounts" />
</x-layout>
