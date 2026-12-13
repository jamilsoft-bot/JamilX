<?php

/**
 * Hugging Face adapter for Amelio.
 *
 * Wraps the existing HugginfaceApi client without changing its public contract.
 */
class AmelioHuggingFaceAdapter implements AmelioToolCallingProviderAdapter
{
    private $client;

    public function __construct(?HugginfaceApi $client = null)
    {
        $this->client = $client ?? new HugginfaceApi();
    }

    public function getName(): string
    {
        return 'huggingface';
    }

    /**
     * Generate a response using native OpenAI-compatible tool calling.
     *
     * @return array Normalized content and tool calls.
     */
    public function generateWithTools(array $request, array $tools): array
    {
        $messages = isset($request['messages']) ? $request['messages'] : [];
        $openAiTools = [];
        foreach ($tools as $tool) {
            $openAiTools[] = [
                'type' => 'function',
                'function' => [
                    'name' => $tool['name'],
                    'description' => $tool['description'],
                    'parameters' => $tool['parameters'],
                ],
            ];
        }

        $raw = $this->client->sendChatWithTools(
            $messages,
            $openAiTools,
            isset($request['model']) ? $request['model'] : null
        );
        $decoded = json_decode($raw, true);

        if (!is_array($decoded) || !isset($decoded['choices'][0]['message'])) {
            throw new RuntimeException('Hugging Face returned an invalid tool-calling response.');
        }

        $message = $decoded['choices'][0]['message'];
        $toolCalls = [];

        foreach ((isset($message['tool_calls']) && is_array($message['tool_calls'])) ? $message['tool_calls'] : [] as $call) {
            $function = isset($call['function']) && is_array($call['function']) ? $call['function'] : [];
            $arguments = isset($function['arguments']) ? $function['arguments'] : [];

            if (is_string($arguments)) {
                $arguments = json_decode($arguments, true);
                if (!is_array($arguments)) {
                    throw new RuntimeException('Hugging Face returned malformed JSON tool arguments.');
                }
            }
            if (!is_array($arguments) || !isset($function['name']) || !isset($call['id'])) {
                throw new RuntimeException('Hugging Face returned an incomplete tool call.');
            }

            $toolCalls[] = [
                'id' => isset($call['id']) ? (string) $call['id'] : '',
                'name' => isset($function['name']) ? (string) $function['name'] : '',
                'arguments' => is_array($arguments) ? $arguments : [],
                'provider_data' => $call,
            ];
        }

        return [
            'content' => isset($message['content']) && is_string($message['content']) ? $message['content'] : '',
            'tool_calls' => $toolCalls,
            'provider_data' => $decoded,
            'assistant_message' => $message,
        ];
    }

    public function generate(array $request): string
    {
        if (!isset($request['prompt']) || !is_string($request['prompt'])) {
            throw new InvalidArgumentException('Amelio provider requests require a string prompt.');
        }

        $model = isset($request['model']) ? $request['model'] : null;
        $systemPrompt = isset($request['system_prompt']) ? $request['system_prompt'] : null;

        return $this->client->sendChat($request['prompt'], $model, $systemPrompt);
    }
}
