<?php

/**
 * Thin bridge between JamilX's existing Task Engine and Amelio agents.
 *
 * This task deliberately does not implement its own queue, scheduler, retry
 * policy, or persistence. Lifecycle remains owned by JX_TaskEngine.
 */
class AmelioAgentTask
{
    public function execute($input, $context = [])
    {
        if (!is_array($input)) {
            throw new InvalidArgumentException('Amelio agent task input must be an array.');
        }

        if (!isset($input['agent']) || !is_string($input['agent']) || trim($input['agent']) === '') {
            throw new InvalidArgumentException('Amelio agent task requires an agent key.');
        }

        if (!isset($input['prompt']) || !is_string($input['prompt']) || trim($input['prompt']) === '') {
            throw new InvalidArgumentException('Amelio agent task requires a prompt.');
        }

        if (!is_array($context)) {
            throw new InvalidArgumentException('Amelio task execution context must be an array.');
        }

        $options = isset($input['options']) ? $input['options'] : [];
        if (!is_array($options)) {
            throw new InvalidArgumentException('Amelio agent task options must be an array.');
        }

        $taskContext = isset($options['context']) ? $options['context'] : [];
        if (!is_array($taskContext)) {
            throw new InvalidArgumentException('Amelio task context option must be an array.');
        }

        // Explicit per-task options take precedence over engine context.
        $options['context'] = array_merge($context, $taskContext);

        $agent = JX_Amelio()->agent(trim($input['agent']));

        if (isset($input['conversation_id'])) {
            if (!isset($input['owner_id']) || !is_string($input['owner_id']) || trim($input['owner_id']) === '') {
                throw new InvalidArgumentException('Conversation tasks require the authenticated owner ID.');
            }

            return $agent->runInConversation(
                $input['conversation_id'],
                $input['owner_id'],
                $input['prompt'],
                $options
            );
        }

        return $agent->run($input['prompt'], $options);
    }
}
