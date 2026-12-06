@php($title = $theory ? 'Create theory' : 'Suggest a prediction')
<x-layout :title="$title"><x-heading :title="$title" />
<form class="card fields" method="post" action="{{ route($theory ? 'theories.publish' : 'suggestions.store') }}">@csrf
    @if($theory)
        <label>Title<input name="title" value="{{ old('title') }}" maxlength="180" required></label>
        <label>Category<input name="category" value="{{ old('category') }}" maxlength="80" required></label>
        <label>Summary<textarea name="summary" maxlength="500" required>{{ old('summary') }}</textarea></label>
        <label>Theory<textarea name="body" rows="9" maxlength="20000" required>{{ old('body') }}</textarea></label>
        <label>Contains spoilers through chapter <span class="muted">(optional)</span><input name="spoiler_chapter" type="number" min="1" value="{{ old('spoiler_chapter') }}"></label>
    @else <label>Prediction question<input name="question" value="{{ old('question') }}" minlength="8" maxlength="200" required></label>@endif
    <button class="gold">{{ $theory ? 'Publish theory' : 'Submit suggestion' }}</button>
</form></x-layout>
