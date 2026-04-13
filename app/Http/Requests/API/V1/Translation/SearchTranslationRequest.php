<?php

namespace App\Http\Requests\API\V1\Translation;

use App\Models\Translation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchTranslationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'locale' => ['nullable', 'string', Rule::in(Translation::supportedLocales())],
            'key' => 'nullable|string|max:255',
            'content' => 'nullable|string',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'locale.in' => 'The selected locale is not supported. Supported locales are: :values.',
            'key.max' => 'The key may not be longer than 255 characters.',
            'tags.array' => 'Tags must be provided as an array.',
            'tags.*.string' => 'Each tag must be a string.',
            'per_page.integer' => 'Per page must be an integer.',
            'per_page.min' => 'Per page must be at least 1.',
            'per_page.max' => 'Per page may not exceed 100.',
            'page.integer' => 'Page must be an integer.',
            'page.min' => 'Page must be at least 1.',
        ];
    }

    public function attributes(): array
    {
        return [
            'locale' => 'locale',
            'key' => 'translation key',
            'content' => 'translation content',
            'tags' => 'tags',
            'per_page' => 'per page',
            'page' => 'page',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Trim and lowercase locale
        if ($this->has('locale')) {
            $this->merge([
                'locale' => strtolower(trim((string) $this->input('locale', ''))),
            ]);
        }

        if ($this->has('key')) {
            $this->merge([
                'key' => trim((string) $this->input('key', '')),
            ]);
        }

        if ($this->has('tags') && ! is_array($this->input('tags'))) {
            $raw = $this->input('tags');
            $this->merge([
                'tags' => is_string($raw) ? array_filter(explode(',', $raw)) : [],
            ]);
        }

        if (! $this->has('per_page')) {
            $this->merge(['per_page' => 15]);
        }
    }
}
