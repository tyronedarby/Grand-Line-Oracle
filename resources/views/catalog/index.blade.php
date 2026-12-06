@php($title = \App\Models\Entry::SECTIONS[$section][1])
<x-layout :title="$title">
    <x-heading :title="$title">{{ match ($section) {
        'theories'=>'Discover clues, debate mysteries and explore community theories.',
        'predictions'=>'Make your call on future story events using virtual berries.',
        default=>'Explore the community without creating an account.',
    } }}</x-heading>
    @if(in_array($section,['theories','predictions']))
        @php($label = $section === 'theories' ? '+ Create theory' : 'Suggest a prediction')
        @guest <x-auth-link class="button gold">{{ $label }}</x-auth-link>
        @else <a class="button gold" href="{{ route($section === 'theories' ? 'theories.create' : 'predictions.suggest') }}">{{ $label }}</a> @endguest
        <div class="filters">
            <a @class(['button','active'=>!request('category')]) href="{{ request()->fullUrlWithoutQuery(['category','page']) }}">All</a>
            @foreach($categories as $category)<a @class(['button','active'=>request('category')===$category]) href="{{ route('entries.index', ['section'=>$section,'category'=>$category] + request()->only('q','sort')) }}">{{ $category }}</a>@endforeach
        </div>
    @endif
    @if($section === 'theories')
        <nav class="theory-sort" aria-label="Sort theories">
            @foreach(['newest'=>'Newest','discussed'=>'Most discussed','votes'=>'Top voted'] as $key=>$label)
                <a href="{{ route('entries.index', ['section'=>$section,'sort'=>$key] + request()->only('q','category')) }}"
                   @if($sort === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    @endif
    <div @class(['market-grid'=>$section==='predictions','list-grid'=>!in_array($section,['theories','predictions'])])>
        @forelse($records as $record)
            <x-dynamic-component :component="match($section){'theories'=>'theory','predictions'=>'market',default=>'archive'}" :record="$record" />
        @empty <p class="card empty">No matching {{ $section }}.</p> @endforelse
    </div>
    <x-pager :items="$records" />
</x-layout>
