<?php

/**
 * Minimal example of a class-based JamilX task.
 * Run with: $result = $TASK_ENGINE->run('JX_DemoTask', $input);
 */
class JX_DemoTask extends JX_Task implements JX_TaskI
{
    protected function handle()
    {
        return [
            'input' => $this->getInput(),
            'context' => $this->getContext(),
        ];
    }
}
 