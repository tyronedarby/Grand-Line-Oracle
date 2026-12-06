@php($labels=['terms'=>'Terms of Service','privacy'=>'Privacy Policy','guidelines'=>'Community guidelines','contact'=>'Contact'])
<x-layout :title="$labels[$page]"><x-heading :title="$labels[$page]" /><div class="card">
@switch($page)
@case('terms')<p>Grand Line Oracle is an unofficial fan project. Virtual berries are free and have no monetary value. They cannot be bought, transferred or redeemed.</p>@break
@case('privacy')<p>Your username, biography, avatar and public contributions are visible to visitors. Your email is used for sign-in and password recovery. Your wallet history is private. Deleting your account removes its link to the retained transaction history. The site stores a session cookie and saves your theme choice in your browser.</p>@break
@case('guidelines')<p>Mark spoilers, distinguish speculation from official information, credit your sources and treat other pirates with respect. Share official reading links instead of manga scans.</p>@break
@case('contact')<p>For questions about a community entry, use its discussion. For account recovery, request a link at your registered email address.</p><a class="link" href="{{ route('password.request') }}">Recover account</a>@break
@endswitch</div></x-layout>
