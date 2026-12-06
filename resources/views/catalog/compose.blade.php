@php
    $type = \App\Models\Entry::MEMBER_ENTRY_TYPES[$section];
    $title = 'Create '.$type;
    $titleLabel = match ($section) {
        'predictions' => 'Prediction question',
        'mysteries' => 'Mystery title or question',
        'chapters' => 'Chapter and discussion title',
        default => 'Title',
    };
    $bodyLabel = match ($section) {
        'predictions' => 'Prediction details',
        'mysteries' => 'What do we know, and what remains unexplained?',
        'chapters' => 'Opening post',
        default => 'Theory',
    };
@endphp
<x-layout :title="$title">
    <x-heading :title="$title" />
    <form class="card fields" method="post" enctype="multipart/form-data" action="{{ route($section.'.publish') }}">
        @csrf
        <label>{{ $titleLabel }}<input name="title" value="{{ old('title') }}" maxlength="180" required></label>
        <label>Category<input name="category" value="{{ old('category') }}" maxlength="80" required></label>
        <label>Summary<textarea name="summary" maxlength="500" required>{{ old('summary') }}</textarea></label>
        <label>{{ $bodyLabel }}<textarea name="body" rows="7" maxlength="20000" required>{{ old('body') }}</textarea></label>
        <label>Contains spoilers through chapter <span class="muted">(optional)</span>
            <input name="spoiler_chapter" type="number" min="1" max="100000" value="{{ old('spoiler_chapter') }}">
        </label>
        @if(in_array($section, \App\Models\EvidenceImage::SECTIONS, true))
            <x-evidence-input />
        @endif
        @if($section === 'predictions')
            <x-market-fields :required="true" />
        @endif
        <button class="gold">Publish {{ $type }}</button>
    </form>
</x-layout>
