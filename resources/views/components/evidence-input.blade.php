@props(['remaining' => \App\Models\EvidenceImage::MAX_PER_ENTRY, 'required' => false])
<label>Evidence images @unless($required)<span class="muted">(optional)</span>@endunless
    <input type="file" name="evidence[]" accept="image/jpeg,image/png,image/webp" multiple @required($required) aria-describedby="evidence-help">
</label>
<p class="tiny" id="evidence-help">Choose up to {{ $remaining }} {{ \Illuminate\Support\Str::plural('image', $remaining) }}. JPEG, PNG or WebP, up to 2 MB each and 4096 pixels per side.</p>
