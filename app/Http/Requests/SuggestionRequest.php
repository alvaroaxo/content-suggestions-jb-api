<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class SuggestionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'prompt' => ['required', 'string', 'min:2', 'max:200'],
            'count' => ['sometimes', 'integer', 'min:3', 'max:5'],
            'provider' => ['sometimes', 'string', 'in:static,openai,gemini'],
        ];
    }

    public function messages(): array
    {
        return [
            'prompt.required' => 'The prompt field is required.',
            'prompt.min' => 'The prompt must be at least :min characters.',
            'prompt.max' => 'The prompt may not be greater than :max characters.',
            'count.min' => 'At least :min suggestions are required.',
            'count.max' => 'At most :max suggestions are allowed.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
