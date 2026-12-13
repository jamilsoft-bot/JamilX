<?php

/**
 * Hugging Face adapter for Amelio.
 *
 * Wraps the existing HugginfaceApi client without changing its public contract.
 */
class AmelioHuggingFaceAdapter implements AmelioProviderAdapter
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
