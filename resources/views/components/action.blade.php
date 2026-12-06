@props(['route','remove'=>false])
@guest
    <x-auth-link {{ $attributes->class('button') }}>{{ $slot }}</x-auth-link>
@else
    <form class="inline" method="post" action="{{ $route }}">@csrf
        @if($remove)<input type="hidden" name="remove" value="1">@endif
        <button {{ $attributes }}>{{ $slot }}</button>
    </form>
@endguest
