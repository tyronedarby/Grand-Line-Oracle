<x-layout title="Bookmarks"><x-heading title="Bookmarks" />@forelse($records as $record)
    <x-theory :record="$record" /><x-action :route="route('entries.action',[$record,'bookmark'])" :remove="true" class="link">Remove bookmark</x-action>
@empty<p class="card empty">Your saved theories will appear here.</p>@endforelse<x-pager :items="$records" /></x-layout>
