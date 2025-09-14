<?php

namespace App\Services\Suggestions;

interface SuggestionProvider
{
    /**
     * Generate content suggestions for a topic.
     *
     * @param string $prompt
     * @param int|null $count Desired number of suggestions (3-5). If null, provider chooses.
     * @return array<int, string>
     */
    public function generate(string $prompt, ?int $count = null): array;
}

