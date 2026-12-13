<?php

/**
 * Gemini adapter for Amelio.
 *
 * Wraps the existing GeminiApi client without changing its public contract.
 */
class AmelioGeminiAdapter implements AmelioToolCallingProviderAdapter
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
        $tools = array_map([$this, 'normalizeGeminiSchema'], $tools);
        $raw = $this->client->generateContentWithTools(
            $contents,
            $tools,
            isset($request['model']) ? $request['model'] : null,
            isset($request['system_prompt']) ? $request['system_prompt'] : null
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

    private function normalizeGeminiSchema(array $tool): array
    {
        if (isset($tool['parameters']) && is_array($tool['parameters'])) {
            $tool['parameters'] = $this->normalizeSchemaNode($tool['parameters']);
        }
        return $tool;
    }

    private function normalizeSchemaNode(array $node): array
    {
        if (isset($node['type']) && is_string($node['type'])) {
            $node['type'] = strtoupper($node['type']);
        }
        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $node[$key] = $this->normalizeSchemaValue($value);
            }
        }
        return $node;
    }

    private function normalizeSchemaValue(array $value): array
    {
        $isList = array_keys($value) === range(0, count($value) - 1);
        if ($isList) {
            foreach ($value as $index => $item) {
                if (is_array($item)) {
                    $value[$index] = $this->normalizeSchemaNode($item);
                }
            }
            return $value;
        }
        return $this->normalizeSchemaNode($value);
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
