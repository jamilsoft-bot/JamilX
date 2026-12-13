<?php

/**
 * A configured Amelio agent.
 *
 * An agent is a reusable execution profile. It does not own a provider client,
 * conversation store, memory store, or tool runtime.
 */
class AmelioAgent
{
    protected $amelio;
    protected $key;
    protected $definition;

    public function __construct(Amelio $amelio, $key, array $definition)
    {
        $this->amelio = $amelio;
        $this->key = $key;
        $this->definition = $definition;
    }

    /**
     * Return the stable agent key.
     *
     * @return string
     */
    public function getKey()
    {
        return $this->key;
    }

    /**
     * Return the agent's configured definition.
     *
     * @return array
     */
    public function getDefinition()
    {
        return $this->definition;
    }

    /**
     * Execute this agent for one prompt.
     *
     * An optional system_prompt in $options overrides the configured
     * instruction for this execution only.
     *
     * @param string $prompt
     * @param array $options
     * @return string Raw provider response.
     */
    public function run($prompt, array $options = [])
    {
        if (!is_string($prompt) || trim($prompt) === '') {
            throw new InvalidArgumentException('An Amelio agent requires a non-empty prompt.');
        }

        $request = [
            'prompt' => $prompt,
        ];

        if (isset($this->definition['model_key'])) {
            $request['model_key'] = $this->definition['model_key'];
        } else {
            $request['provider'] = $this->definition['provider'];

            if (isset($this->definition['model'])) {
                $request['model'] = $this->definition['model'];
            }
        }

        if (array_key_exists('system_prompt', $options)) {
            if (!is_string($options['system_prompt'])) {
                throw new InvalidArgumentException('Agent system_prompt override must be a string.');
            }

            $request['system_prompt'] = $options['system_prompt'];
        } elseif (isset($this->definition['system_prompt'])) {
            $request['system_prompt'] = $this->definition['system_prompt'];
        }

        return $this->amelio->complete($request);
    }
}
