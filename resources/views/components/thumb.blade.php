@props(['direction'])
<svg class="thumb-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    <g @if($direction === 'down') transform="rotate(180 12 12)" @endif>
        <path d="M3 10h4v11H3z M7 11c3-2 5-5 5-8 3-1 4 2 3 6h4a2 2 0 0 1 2 2.4l-1.5 7.2A3 3 0 0 1 16.5 21H11l-4-2z"/>
    </g>
</svg>
