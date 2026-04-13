<?php

namespace App\Http\Requests\API\V1\Translation;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTranslationRequest extends FormRequest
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
            'content' => 'required|string',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
        ];
    }

    public function messages(): array
    {
        return [
            'content.required' => 'The translation content is required.',
            'tags.array' => 'Tags must be provided as an array.',
            'tags.*.string' => 'Each tag must be a string.',
        ];
    }

    public function attributes(): array
    {
        return [
            'content' => 'translation content',
            'tags' => 'tags',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Ensure tags is always an array even if null or string
        if ($this->has('tags') && ! is_array($this->input('tags'))) {
            $raw = $this->input('tags');
            $this->merge([
                'tags' => is_string($raw) ? array_filter(explode(',', $raw)) : [],
            ]);
        }
    }
}
