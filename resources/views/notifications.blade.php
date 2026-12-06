<x-layout title="Notifications"><x-heading title="Notifications" />
@forelse($items as $item)<article class="card"><p>{{ $item->data['message'] ?? 'Account update' }}</p><small>{{ $item->read_at ? 'Read' : 'Unread' }}</small></article>
@empty<p class="card empty">No notifications yet.</p>@endforelse
@if($items->count())<form method="post" action="{{ route('notifications.read') }}">@csrf<button>Mark all read</button></form>@endif<x-pager :items="$items" /></x-layout>
