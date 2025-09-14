<?php

namespace App\Services\Suggestions;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService implements SuggestionProvider
{
    public function generate(string $prompt, ?int $count = null): array
    {
        $count = max(3, min(5, $count ?? 5));

        $apiKey   = config('services.gemini.key');
        $model    = config('services.gemini.model', 'gemini-1.5-flash');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        if (!$apiKey) {
            Log::warning('GeminiService: missing API key');
            return $this->fallback($prompt, $count);
        }

        try {
            $resp = Http::timeout(20)
                ->asJson()
                ->withQueryParameters(['key' => $apiKey])
                ->post($endpoint, [
                    'systemInstruction' => [
                        'role'  => 'system',
                        'parts' => [[
                            'text' => 'You are a helpful assistant for journalists. Produce concise, varied content ideas.'
                        ]],
                    ],
                    'contents' => [[
                        'role'  => 'user',
                        'parts' => [[
                            'text' =>
                                "Generate exactly {$count} distinct suggestions about the topic below.\n".
                                "Respond ONLY with a valid JSON array of strings, no preface, no markdown.\n\n".
                                "Topic: {$prompt}"
                        ]],
                    ]],
                    'generationConfig' => [
                        'temperature' => 0.7,
                        'maxOutputTokens' => 512,
                    ],
                ]);

            if (!$resp->successful()) {
                Log::warning('GeminiService: HTTP not successful', [
                    'status' => $resp->status(),
                    'body'   => $resp->body(),
                ]);
                return $this->fallback($prompt, $count);
            }

            $json = $resp->json();

            $candidates = data_get($json, 'candidates', []);
            if (empty($candidates)) {
                Log::info('GeminiService: empty candidates', ['response' => $json]);
                return $this->fallback($prompt, $count);
            }

            $text = '';
            foreach ($candidates as $candidate) {
                $parts = data_get($candidate, 'content.parts', []);
                foreach ($parts as $part) {
                    $text .= (string) data_get($part, 'text', '');
                }
            }

            $clean = $this->extractJsonArray($text);

            $decoded = json_decode($clean, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::warning('GeminiService: JSON decode error', [
                    'error' => json_last_error_msg(),
                    'clean' => $clean,
                    'raw'   => $text,
                ]);
                return $this->fallback($prompt, $count);
            }

            $list = array_values(array_filter($decoded, 'is_string'));
            if (empty($list)) {
                Log::info('GeminiService: decoded array empty/invalid', ['decoded' => $decoded]);
                return $this->fallback($prompt, $count);
            }

            return array_slice($list, 0, $count);

        } catch (\Throwable $e) {
            Log::error('GeminiService exception: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return $this->fallback($prompt, $count);
        }
    }

    private function extractJsonArray(string $text): string
    {
        $t = trim($text);

        // remove fences type ```json ... ```
        $t = preg_replace('/^```(?:json)?\s*/i', '', $t);
        $t = preg_replace('/\s*```$/', '', $t);

        if (strlen($t) && $t[0] === '[') {
            $depth = 0;
            $out = '';
            $inStr = false;
            $prev = '';
            for ($i = 0; $i < strlen($t); $i++) {
                $ch = $t[$i];
                $out .= $ch;

                if ($ch === '"' && $prev !== '\\') {
                    $inStr = !$inStr;
                }
                if (!$inStr) {
                    if ($ch === '[') $depth++;
                    if ($ch === ']') {
                        $depth--;
                        if ($depth === 0) break;
                    }
                }
                $prev = $ch;
            }
            return trim($out);
        }

        if (preg_match('/\[[\s\S]*\]/', $t, $m)) {
            return trim($m[0]);
        }

        return $t;
    }
}
