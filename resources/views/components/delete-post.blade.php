@props(['post'])
@php($type = \App\Models\Entry::MEMBER_ENTRY_TYPES[$post->section])
<details>
    <summary>Delete {{ $type }}</summary>
    <p>This removes the post and its comments from the site.
        @if($post->market && in_array($post->market->state, ['draft', 'open', 'locked'], true))
            Participants will get back the berries they committed.
        @endif
    </p>
    <form method="post" action="{{ route('admin.posts.destroy', $post) }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="no">Confirm deletion</button>
    </form>
</details>
