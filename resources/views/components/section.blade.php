@props(['href'=>null])
<div class="section-title"><h2>{{ $slot }}</h2>@if($href)<a class="link" href="{{ $href }}">View all →</a>@endif</div>
