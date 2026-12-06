<x-layout title="Administration"><x-heading title="Administration">{{ $users }} accounts · {{ $entries }} community entries</x-heading>
<form class="card fields" method="post" action="{{ route('admin.store') }}">@csrf
    <h2>Publish an entry</h2>
    <label>Section<select name="section">@foreach(\App\Models\Entry::SECTIONS as $key=>[$icon,$label])<option value="{{ $key }}" @selected(old('section')===$key)>{{ $label }}</option>@endforeach</select></label>
    @foreach(['title'=>'Title','category'=>'Category','summary'=>'Summary'] as $key=>$label)<label>{{ $label }}<input name="{{ $key }}" value="{{ old($key) }}" required></label>@endforeach
    <label>Body<textarea name="body" required>{{ old('body') }}</textarea></label><label>Spoilers through chapter<input type="number" min="1" name="spoiler_chapter"></label>
    <fieldset><legend>Prediction markets</legend>
        <label>Eligible chapters<input name="chapters" value="{{ old('chapters') }}"></label>
        <label>Closing deadline (UTC, before expected spoilers)<input type="datetime-local" name="closes_at" value="{{ old('closes_at') }}"></label>
        <label>Official resolution criteria<textarea name="criteria">{{ old('criteria') }}</textarea></label>
    </fieldset><button class="gold">Publish entry</button>
</form>
<x-section>Market management</x-section>
@forelse($markets as $market)<article class="card"><h3>{{ $market->entry->title }}</h3><p>{{ $market->label() }}</p>
@if($market->label()==='open')<form action="{{ route('admin.lock',$market) }}" method="post">@csrf<button>Lock market</button></form>
@else<form class="fields" action="{{ route('admin.settle',$market) }}" method="post">@csrf
    <label>Outcome<select name="outcome"><option value="yes">Yes</option><option value="no">No</option><option value="cancel">Cancel and refund</option></select></label>
    <label>Official release reference or cancellation reason<textarea name="reason" required></textarea></label><button>Confirm settlement</button></form>@endif
</article>@empty<p>No markets awaiting action.</p>@endforelse
<x-section>Recent market suggestions</x-section>@forelse($suggestions as $suggestion)<p class="card">{{ $suggestion->question }}</p>@empty<p>No suggestions yet.</p>@endforelse
</x-layout>
