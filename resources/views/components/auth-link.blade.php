@props(['mode'=>'prompt','returnTo'=>null])
<a {{ $attributes }} href="{{ route($mode === 'register' ? 'register' : 'login',['return_to'=>$returnTo ?? (request()->routeIs('login','register') ? request()->query('return_to','/dashboard') : request()->getRequestUri())]) }}" data-auth="{{ $mode }}" @if($returnTo) data-return-to="{{ $returnTo }}" @endif>{{ $slot }}</a>
