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

    /**
     * Generate a response using native Gemini function calling.
     *
     * @return array Normalized content and tool calls.
     */
    public function generateWithTools(array $request, array $tools): array
    {
        $contents = isset($request['contents']) ? $request['contents'] : [];
        $raw = $this->client->generateContentWithTools(
            $contents,
            $tools,
            isset($request['model']) ? $request['model'] : null
        );
        $decoded = json_decode($raw, true);

        if (!is_array($decoded)) {
            throw new RuntimeException('Gemini returned an invalid tool-calling response.');
        }

        $content = '';
        $toolCalls = [];
        $parts = isset($decoded['candidates'][0]['content']['parts'])
            ? $decoded['candidates'][0]['content']['parts'] : [];

        foreach ($parts as $part) {
            if (isset($part['text']) && is_string($part['text'])) {
                $content .= $part['text'];
            }

            if (isset($part['functionCall']) && is_array($part['functionCall'])) {
                $call = $part['functionCall'];
                $toolCalls[] = [
                    'id' => isset($call['id']) ? (string) $call['id'] : '',
                    'name' => isset($call['name']) ? (string) $call['name'] : '',
                    'arguments' => isset($call['args']) && is_array($call['args']) ? $call['args'] : [],
                    'provider_data' => $part,
                ];
            }
        }

        return [
            'content' => $content,
            'tool_calls' => $toolCalls,
            'provider_data' => $decoded,
        ];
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
