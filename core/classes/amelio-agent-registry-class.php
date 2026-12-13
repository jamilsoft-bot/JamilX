<?php

/**
 * In-memory registry of reusable Amelio agent definitions.
 *
 * Persistence and external configuration loading are intentionally separate
 * concerns and can be added without changing the agent execution contract.
 */
class AmelioAgentRegistry
{
    protected $agents = [];

    /**
     * Register or replace an agent definition.
     *
     * @param string $key
     * @param array $definition
     * @return AmelioAgentRegistry
     */
    public function register($key, array $definition)
    {
        $key = trim($key);

        if ($key === '') {
            throw new InvalidArgumentException('Amelio agent key is required.');
        }

        $this->agents[$key] = $definition;

        return $this;
    }

    public function has($key)
    {
        return isset($this->agents[$key]);
    }

    public function get($key)
    {
        if (!$this->has($key)) {
            throw new InvalidArgumentException('Amelio agent is not registered: ' . $key);
        }

        return $this->agents[$key];
    }

    public function all()
    {
        return $this->agents;
    }

    public function remove($key)
    {
        if (!$this->has($key)) {
            return false;
        }

        unset($this->agents[$key]);

        return true;
    }
}
