<?php

namespace App\Http\Requests;

use App\Models\Entry;
use App\Models\EvidenceImage;
use App\Models\Market;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublishEntryRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_array($options = $this->input('options'))) {
            $labels = array_values(array_filter($options, fn ($label) => $label !== null && $label !== ''));
            $this->merge(['options' => $labels ?: null]);
        }

        if ($this->route('section') !== null) {
            $this->merge(['section' => $this->route('section')]);
        }
    }

    public function rules(): array
    {
        return [
            'section' => ['required', Rule::in(array_keys(Entry::SECTIONS))],
            'title' => 'required|string|max:180',
            'category' => ['required', 'string', Rule::in(Entry::CATEGORIES)],
            'wiki_title' => ['nullable', 'string', 'max:255', 'not_regex:/[|\x00-\x1f\x7f]/u'],
            'summary' => 'required|string|max:500',
            'body' => 'required|string|max:20000',
            'spoiler_chapter' => $this->routeIs('admin.store') ? 'nullable|integer|min:1' : 'nullable|integer|between:1,100000',
            'evidence' => [
                Rule::prohibitedIf(! in_array($this->input('section'), EvidenceImage::SECTIONS, true)),
                'nullable', 'array', 'max:'.EvidenceImage::MAX_PER_ENTRY,
            ],
            'evidence.*' => EvidenceImage::FILE_RULES,
            'chapters' => 'exclude_unless:section,predictions|required|string|max:80',
            'options' => 'exclude_unless:section,predictions|nullable|array|min:2|max:'.Market::MAX_OPTIONS,
            'options.*' => 'exclude_unless:section,predictions|bail|required|string|max:80|distinct:ignore_case',
            'criteria' => 'exclude_unless:section,predictions|required|string|max:2000',
            'closes_at' => 'exclude_unless:section,predictions|required|date|after:now',
        ];
    }
}
