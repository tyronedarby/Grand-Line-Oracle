<x-layout title="Administration"><x-heading title="Administration">{{ $users }} accounts · {{ $entries }} community entries</x-heading>
<p><a class="button outline" href="{{ route('admin.accounts') }}">Manage accounts</a>
    <a class="button outline" href="{{ route('admin.posts') }}">Manage posts</a></p>
<section id="theory-review" aria-labelledby="theory-review-heading">
    <h2 id="theory-review-heading">Theory review</h2>
    @forelse($pendingTheories as $theory)
        <article class="card">
            <h3>{{ $theory->title }}</h3>
            <p>By {{ $theory->author?->username ?? 'Former pirate' }} · {{ $theory->status }}</p>
            <details><summary>Review theory</summary>
                <p>{{ $theory->summary }}</p><div class="prose">{{ $theory->body }}</div>
                <a class="link" href="{{ $theory->url() }}">Open theory and evidence</a>
            </details>
            <x-confirm-theory :theory="$theory" />
        </article>
    @empty
        <p class="card empty">No member theories are awaiting confirmation.</p>
    @endforelse
    <x-pager :items="$pendingTheories" />
</section>
<form class="card fields" method="post" enctype="multipart/form-data" action="{{ route('admin.store') }}">@csrf
    <h2>Publish an entry</h2>
    <label>Section<select name="section">@foreach(\App\Models\Entry::SECTIONS as $key=>[$icon,$label])<option value="{{ $key }}" @selected(old('section')===$key)>{{ $label }}</option>@endforeach</select></label>
    <label>Title<input name="title" value="{{ old('title') }}" required></label>
    <x-category-select />
    <label>Summary<input name="summary" value="{{ old('summary') }}" required></label>
    <label>Body<textarea name="body" required>{{ old('body') }}</textarea></label><label>Spoilers through chapter<input type="number" min="1" name="spoiler_chapter"></label>
    <fieldset data-evidence-sections="{{ json_encode(\App\Models\EvidenceImage::SECTIONS) }}">
        <legend>Theory, mystery and chapter discussion evidence</legend>
        <x-evidence-input />
    </fieldset>
    <x-wiki-source-field />
    <x-market-fields />
    <button class="gold">Publish entry</button>
</form>
<x-section>Market management</x-section>
@forelse($markets as $market)@continue(!$market->entry)<article class="card"><h3>{{ $market->entry->title }}</h3><p>{{ $market->label() }}</p>
@if($market->label()==='open')<form action="{{ route('admin.lock',$market) }}" method="post">@csrf<button>Lock market</button></form>
@else<form class="fields" action="{{ route('admin.settle',$market) }}" method="post">@csrf
    <label>Outcome<select name="outcome">@foreach($market->answers() as $key=>$answer)<option value="{{ $key }}">{{ $answer }}</option>@endforeach<option value="cancel">Cancel and refund</option></select></label>
    <label>Official release reference or cancellation reason<textarea name="reason" required></textarea></label><button>Confirm settlement</button></form>@endif
</article>@empty<p>No markets awaiting action.</p>@endforelse
<x-section>Recent market suggestions</x-section>@forelse($suggestions as $suggestion)<p class="card">{{ $suggestion->question }}</p>@empty<p>No suggestions yet.</p>@endforelse
</x-layout>
