<?php

namespace App\Services\Suggestions;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class OpenAIService implements SuggestionProvider
{
    public function generate(string $prompt, ?int $count = null): array
    {
        $count = $count ?? 5;
        $count = max(3, min(5, $count));

        $apiKey = config('services.openai.key');
        if (!$apiKey) {
            return $this->fallback($prompt, $count);
        }

        $system = 'You are a helpful assistant for journalists. '
                .'Generate concise, varied content ideas.';
        $user = "Topic: {$prompt}\n"
              ."Generate {$count} distinct content suggestions."
              ." Respond ONLY as a JSON array of strings.";

        try {
            $resp = Http::withToken($apiKey)
                ->timeout(20)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => config('services.openai.model', 'gpt-4o-mini'),
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $user],
                    ],
                    'temperature' => 0.7,
                ]);

            if (!$resp->successful()) {
                return $this->fallback($prompt, $count);
            }

            $content = data_get($resp->json(), 'choices.0.message.content');
            $parsed = $this->parseArrayJson($content);
            if (!empty($parsed)) {
                return array_slice($parsed, 0, $count);
            }
        } catch (\Throwable $e) {
            // Swallow errors and fallback to static templates.
        }
        return [];
    }

    /**
     * Tries to parse a JSON array of strings from a model response.
     * @return array<int, string>
     */
    private function parseArrayJson(?string $content): array
    {
        if (!$content) return [];
        $content = trim($content);
        // Extract JSON array if wrapped in code fences or text.
        if (Str::startsWith($content, '```')) {
            $content = preg_replace('/^```[a-zA-Z]*\n|\n```$/', '', $content);
        }
        $decoded = json_decode($content, true);
        return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
    }
}

