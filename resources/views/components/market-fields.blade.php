@props(['required' => false])
<fieldset>
    <legend>Prediction rules</legend>
    <details @if(old('options')) open @endif>
        <summary>Multiple-choice answers (optional)</summary>
        <p>Leave these blank for Yes/No, or enter 2–{{ \App\Models\Market::MAX_OPTIONS }} different answers. Readers choose one.</p>
        @for($i = 0; $i < \App\Models\Market::MAX_OPTIONS; $i++)
            <label>Answer {{ $i + 1 }}
                <input name="options[]" value="{{ is_string(old('options.'.$i)) ? old('options.'.$i) : '' }}" maxlength="80">
            </label>
        @endfor
    </details>
    <label>Eligible chapter or chapter range
        <input name="chapters" value="{{ old('chapters') }}" maxlength="80" @required($required)>
    </label>
    <label>Closing deadline (UTC, before expected spoilers)
        <input type="datetime-local" name="closes_at" value="{{ old('closes_at') }}" @required($required)>
    </label>
    <label>How will the official release determine the correct answer?
        <textarea name="criteria" maxlength="2000" @required($required)>{{ old('criteria') }}</textarea>
    </label>
</fieldset>
