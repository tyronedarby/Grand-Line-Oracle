@props(['record'])
@if(in_array($record->section, \App\Models\EvidenceImage::SECTIONS, true))
        @php
            $images = $record->evidenceImages;
            $remaining = \App\Models\EvidenceImage::MAX_PER_ENTRY - $images->count();
            $canAttach = auth()->check() && auth()->id() === $record->author_id && $remaining > 0;
        @endphp
        @if($images->isNotEmpty() || $canAttach)
            <section id="evidence">
                <h3>Evidence</h3>
                @if($images->isNotEmpty())
                    <div class="evidence-gallery">
                        @foreach($images as $image)
                            @php
                                $url = route('evidence.show', [$record->section, $record, $image]);
                            @endphp
                            <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="Open evidence image {{ $loop->iteration }} at full size in a new tab">
                                <img src="{{ $url }}" alt="Evidence image {{ $loop->iteration }} for {{ $record->title }}" loading="lazy">
                            </a>
                        @endforeach
                    </div>
                @endif
                @if($canAttach)
                    <details><summary>Add evidence</summary>
                        <form class="fields" method="post" enctype="multipart/form-data" action="{{ route('evidence.store', [$record->section, $record]) }}">
                            @csrf
                            <x-evidence-input :remaining="$remaining" :required="true" />
                            <button class="gold">Upload images</button>
                        </form>
                    </details>
                @endif
            </section>
        @endif
    @endif
