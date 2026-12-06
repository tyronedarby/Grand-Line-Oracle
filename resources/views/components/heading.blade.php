@props(['title'])
<div class="page-head"><p class="eyebrow">EXPLORE THE GRAND LINE</p><h1>{{ $title }}</h1>@if($slot->isNotEmpty())<p>{{ $slot }}</p>@endif</div>
