<x-layout title="Search"><x-heading title="Search the Grand Line" />
<form class="filters" action="{{ route('search') }}"><input type="search" name="q" aria-label="Search public content" value="{{ $term }}" maxlength="160"><button class="gold">Search</button></form>
@forelse($records as $record)<article class="card"><div class="tag">{{ $record->section }} · {{ $record->category }}</div><h3><a data-detail href="{{ $record->url() }}">{{ $record->title }}</a></h3><p>{{ $record->summary }}</p></article>@empty<p class="card empty">No matching public entries.</p>@endforelse
<x-pager :items="$records" /></x-layout>
