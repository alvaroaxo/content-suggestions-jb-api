<?php

namespace App\Http\Controllers;

use App\Http\Requests\SuggestionRequest;
use App\Services\Suggestions\SuggestionProvider;
use App\Services\Suggestions\OpenAIService;
use App\Services\Suggestions\GeminiService;
use Illuminate\Http\JsonResponse;

class SuggestionController extends Controller
{
    public function store(SuggestionRequest $request): JsonResponse
    {
        $prompt = $request->string('prompt')->toString();
        $count = $request->integer('count') ?: null;
        $providerName = $request->string('provider')->toString() ?: config('suggestions.provider', 'openai');

        $provider = $this->resolveProvider($providerName);
        $suggestions = $provider->generate($prompt, $count);

        return response()->json([
            'topic' => $prompt,
            'count' => count($suggestions),
            'provider' => $providerName,
            'suggestions' => $suggestions,
        ]);
    }

    private function resolveProvider(string $name): SuggestionProvider
    {
        return match ($name) {
            'gemini' => app(GeminiService::class),
            default => app(OpenAIService::class),
        };
    }
}
