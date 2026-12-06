<label>Category
    <select name="category" required>
        <option value="" disabled @selected(!in_array(old('category'), \App\Models\Entry::CATEGORIES, true))>Choose a category</option>
        @foreach(\App\Models\Entry::CATEGORIES as $category)
            <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
        @endforeach
    </select>
</label>
