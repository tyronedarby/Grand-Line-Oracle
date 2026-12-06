@props(['theory'])
<form method="post" action="{{ route('admin.theories.confirm', $theory) }}">
    @csrf
    <button class="gold" type="submit">Confirm theory</button>
    <small>{{ number_format(max(0, (int) config('bounty.confirmed_theory'))) }} bounty for the author</small>
</form>
