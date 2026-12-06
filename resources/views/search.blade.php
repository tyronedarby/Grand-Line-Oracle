<x-layout title="Search"><x-heading title="Search the Grand Line" />
<form class="filters" action="{{ route('search') }}"><input type="search" name="q" aria-label="Search public content" value="{{ $term }}" maxlength="160"><button class="gold">Search</button></form>
@forelse($records as $record)<article class="card"><div class="tag">{{ $record->section }} · {{ $record->category }}</div><h3><a data-detail href="{{ $record->url() }}">{{ $record->title }}</a></h3><p>{{ $record->summary }}</p></article>@empty<p class="card empty">No matching public entries.</p>@endforelse
@if($term !== '')<p><a class="link" href="{{ route('wiki',['q'=>$term]) }}">Look up “{{ $term }}” on the One Piece Wiki</a> <small>Wiki titles may contain spoilers.</small></p>@endif
<x-pager :items="$records" /></x-layout>
