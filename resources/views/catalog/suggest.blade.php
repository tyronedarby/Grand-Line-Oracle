<x-layout title="Suggest a prediction">
    <x-heading title="Suggest a prediction" />
    <form class="card fields" method="post" action="{{ route('suggestions.store') }}">
        @csrf
        <label>Prediction question<input name="question" value="{{ old('question') }}" minlength="8" maxlength="200" required></label>
        <button class="gold">Submit suggestion</button>
    </form>
</x-layout>
