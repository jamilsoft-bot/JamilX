<?php

/**
 * In-memory registry and dispatcher for Amelio tools.
 */
class AmelioToolRegistry
{
    protected $tools = [];

    /**
     * Register or replace a tool implementation.
     *
     * @param AmelioTool $tool
     * @return AmelioToolRegistry
     */
    public function register(AmelioTool $tool)
    {
        $name = strtolower(trim($tool->getName()));

        if ($name === '') {
            throw new InvalidArgumentException('An Amelio tool must have a name.');
        }

        $this->tools[$name] = $tool;

        return $this;
    }

    public function has($name)
    {
        return isset($this->tools[strtolower(trim($name))]);
    }

    /**
     * Retrieve a registered tool.
     *
     * @param string $name
     * @return AmelioTool
     */
    public function get($name)
    {
        $name = strtolower(trim($name));

        if (!$this->has($name)) {
            throw new InvalidArgumentException('Amelio tool is not registered: ' . $name);
        }

        return $this->tools[$name];
    }

    /**
     * Return registered tool identifiers.
     *
     * @return array
     */
    public function all()
    {
        return array_keys($this->tools);
    }

    /**
     * Execute a registered tool.
     *
     * @param string $name
     * @param array $input
     * @return mixed
     */
    public function execute($name, array $input = [])
    {
        return $this->get($name)->execute($input);
    }

    /**
     * Remove a registered tool.
     *
     * @param string $name
     * @return bool
     */
    public function remove($name)
    {
        $name = strtolower(trim($name));

        if (!$this->has($name)) {
            return false;
        }

        unset($this->tools[$name]);

        return true;
    }
}
