@props(['pirates','offset'=>0])
<div class="card">@forelse($pirates as $pirate)
    <a class="rank" href="{{ route('profile',$pirate) }}"><span class="place">#{{ $offset+$loop->iteration }}</span><span class="avatar">{{ strtoupper(substr($pirate->username,0,1)) }}</span><div><strong>{{ $pirate->username }}</strong><small>฿ {{ number_format($pirate->bounty) }} bounty</small></div></a>
@empty <p class="empty">The first pirate to join will appear here.</p> @endforelse</div>
