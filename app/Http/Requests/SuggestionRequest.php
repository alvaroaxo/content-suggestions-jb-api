<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;

class SuggestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Be resilient to different content types / shapes
        if (!$this->has('prompt')) {
            $raw = $this->getContent();
            if (app()->environment('local')) {
                Log::info('suggestions.prepareForValidation', [
                    'content_type' => $this->headers->get('content-type'),
                    'accept' => $this->headers->get('accept'),
                    'origin' => $this->headers->get('origin'),
                    'raw_preview' => is_string($raw) ? substr($raw, 0, 256) : null,
                    'initial_input' => $this->all(),
                ]);
            }
            if (is_string($raw) && strlen(trim($raw)) > 0) {
                $trim = trim($raw);
                // Try parse JSON body if Content-Type was wrong
                $decoded = json_decode($trim, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    if (!isset($decoded['prompt'])) {
                        // Accept common aliases
                        if (isset($decoded['topic'])) {
                            $decoded['prompt'] = $decoded['topic'];
                        } elseif (isset($decoded['q'])) {
                            $decoded['prompt'] = $decoded['q'];
                        }
                    }
                    $this->merge($decoded);
                } else {
                    // Try URL-encoded string fallback (e.g. prompt=sports&count=3)
                    if (str_contains($trim, '=')) {
                        $pairs = [];
                        parse_str($trim, $pairs);
                        if (is_array($pairs) && !empty($pairs)) {
                            if (!isset($pairs['prompt'])) {
                                if (isset($pairs['topic'])) {
                                    $pairs['prompt'] = $pairs['topic'];
                                } elseif (isset($pairs['q'])) {
                                    $pairs['prompt'] = $pairs['q'];
                                }
                            }
                            $this->merge($pairs);
                        }
                    }

                    // If raw is just plain text, treat it as the prompt
                    if (!$this->has('prompt')) {
                        $this->merge(['prompt' => $trim]);
                    }
                }
            }
        }
        if (app()->environment('local')) {
            Log::info('suggestions.afterPrepare', [
                'final_input' => $this->all(),
            ]);
        }
    }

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
