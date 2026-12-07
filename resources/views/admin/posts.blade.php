<x-layout title="Manage posts">
    <x-heading title="Manage posts"><a class="link" href="{{ route('admin') }}">Back to administration</a></x-heading>

    <form class="filters" method="get" action="{{ route('admin.posts') }}">
        <input type="search" name="q" aria-label="Search by title or author" placeholder="Search by title or author" maxlength="180" value="{{ $search }}">
        <select name="section" aria-label="Post type">
            <option value="">All post types</option>
            @foreach($types as $key => $type)
                <option value="{{ $key }}" @selected($section === $key)>{{ ucfirst($type) }}</option>
            @endforeach
        </select>
        <button class="gold">Search</button>
    </form>

    @forelse($posts as $post)
        <article class="card">
            <div class="tag">{{ ucfirst($types[$post->section]) }} · {{ $post->market?->label() ?? $post->status }}</div>
            <h3>{{ $post->title }}</h3>
            <p>By {{ $post->author?->username ?? 'Community archive' }}</p>
            <details>
                <summary>Review post</summary>
                <p>{{ $post->summary }}</p>
                <div class="prose">{{ $post->body }}</div>
                <p><a class="link" href="{{ $post->url() }}">Open post</a></p>
            </details>
            <x-delete-post :post="$post" />
        </article>
    @empty
        <p class="card empty">No posts match your search.</p>
    @endforelse
    <x-pager :items="$posts" />
</x-layout>
