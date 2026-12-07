<x-layout title="Theory review">
    <x-heading title="Theory review"><a class="link" href="{{ route('admin') }}">Back to administration</a></x-heading>

    @forelse($pendingTheories as $theory)
        <article class="card">
            <h3>{{ $theory->title }}</h3>
            <p>By {{ $theory->author?->username ?? 'Former pirate' }} · {{ $theory->status }}</p>
            <details>
                <summary>Review theory</summary>
                <p>{{ $theory->summary }}</p>
                <div class="prose">{{ $theory->body }}</div>
                <p><a class="link" href="{{ $theory->url() }}">Open theory and evidence</a></p>
            </details>
            <x-confirm-theory :theory="$theory" />
        </article>
    @empty
        <p class="card empty">No member theories are awaiting confirmation.</p>
    @endforelse

    <x-pager :items="$pendingTheories" />
</x-layout>
