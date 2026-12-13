<?php

/**
 * Gemini adapter for Amelio.
 *
 * Wraps the existing GeminiApi client without changing its public contract.
 */
class AmelioGeminiAdapter implements AmelioProviderAdapter
{
    private $client;

    public function __construct(?GeminiApi $client = null)
    {
        $this->client = $client ?? new GeminiApi();
    }

    public function getName(): string
    {
        return 'gemini';
    }

    public function generate(array $request): string
    {
        if (!isset($request['prompt']) || !is_string($request['prompt'])) {
            throw new InvalidArgumentException('Amelio provider requests require a string prompt.');
        }

        $model = isset($request['model']) ? $request['model'] : null;

        return $this->client->generateContent($request['prompt'], $model);
    }
}
