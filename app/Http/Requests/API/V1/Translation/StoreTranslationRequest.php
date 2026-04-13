<?php

namespace App\Http\Requests\API\V1\Translation;

use App\Models\Translation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTranslationRequest extends FormRequest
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
            'key'     => 'required|string|max:255',
            'locale' => ['required', 'string', Rule::in(Translation::supportedLocales())],
            'content' => 'required|string',
            'tags'    => 'nullable|array',
            'tags.*'  => 'string',
        ];
    }

    public function messages(): array
    {
        return [
            'key.required'          => 'The translation key is required.',
            'key.unique'            => 'A translation with this key already exists for the selected locale.',
            'locale.required'       => 'The locale is required.',
            'locale.in'             => 'The selected locale is not supported. Supported locales are: :values.',
            'content.required'      => 'The translation content is required.',
            'content.max'           => 'The content may not be longer than 65,535 characters.',
            'tags.array'            => 'Tags must be provided as an array.',
            'tags.*.string'         => 'Each tag must be a string.',
            'tags.*.max'            => 'Each tag may not be longer than 50 characters.',
        ];
    }

    public function attributes(): array
    {
        return [
            'key'     => 'translation key',
            'locale'  => 'language locale',
            'content' => 'translation content',
            'tags'    => 'tags',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Trim key and locale for consistency
        $this->merge([
            'key'    => trim($this->key ?? ''),
            'locale' => strtolower(trim($this->locale ?? '')),
        ]);

        // Ensure tags is always an array even if null or string
        if ($this->has('tags') && !is_array($this->tags)) {
            $this->merge([
                'tags' => is_string($this->tags) ? explode(',', $this->tags) : [],
            ]);
        }
    }
}
