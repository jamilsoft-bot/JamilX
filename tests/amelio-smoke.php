<?php

/**
 * Standalone Amelio regression smoke tests.
 *
 * Run from the repository root:
 *   php tests/amelio-smoke.php
 *
 * No provider credentials or external services are required.
 */

$root = dirname(__DIR__);
chdir($root);

$files = [
    'core/classes/a-amelio-provider-adapter-interface.php',
    'core/classes/a-amelio-tool-calling-provider-interface.php',
    'core/classes/a-amelio-tool-interface.php',
    'core/classes/a-amelio-described-tool-interface.php',
    'core/classes/a-amelio-context-provider-interface.php',
    'core/classes/a-amelio-conversation-store-interface.php',
    'core/classes/gemini-api-class.php',
    'core/classes/huggingface-api-class.php',
    'core/classes/amelio-model-registry-class.php',
    'core/classes/amelio-agent-registry-class.php',
    'core/classes/amelio-tool-registry-class.php',
    'core/classes/amelio-context-class.php',
    'core/classes/amelio-conversation-manager-class.php',
    'core/classes/amelio-file-conversation-store-class.php',
    'core/classes/amelio-gemini-adapter-class.php',
    'core/classes/amelio-huggingface-adapter-class.php',
    'core/classes/amelio-agent-class.php',
    'core/classes/amelio-class.php',
    'core/classes/task-engine-class.php',
    'tasks/AmelioAgentTask.php',
];

foreach ($files as $file) {
    require_once $root . DIRECTORY_SEPARATOR . $file;
}

function JX_Amelio()
{
    return Amelio::instance();
}

function amelioAssert($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
    echo "PASS: " . $message . PHP_EOL;
}

class AmelioSmokeAdapter implements AmelioToolCallingProviderAdapter
{
    private $toolRound = 0;

    public function getName(): string
    {
        return 'smoke';
    }

    public function generate(array $request): string
    {
        return 'smoke:' . $request['prompt'];
    }

    public function generateWithTools(array $request, array $tools): array
    {
        $this->toolRound++;
        if ($this->toolRound === 1) {
            return [
                'content' => '',
                'tool_calls' => [[
                    'id' => 'smoke-call-1',
                    'name' => 'echo',
                    'arguments' => ['value' => 'tool-ok'],
                ]],
            ];
        }

        return ['content' => 'tool-cycle-ok', 'tool_calls' => []];
    }
}

class AmelioSmokeTool implements AmelioDescribedTool
{
    public function getName(): string
    {
        return 'echo';
    }

    public function execute(array $input)
    {
        return isset($input['value']) ? $input['value'] : null;
    }

    public function getDescription(): string
    {
        return 'Return the supplied value.';
    }

    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['value' => ['type' => 'string']],
            'required' => ['value'],
        ];
    }
}

$storage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'amelio-smoke-' . bin2hex(random_bytes(6));

try {
    $store = new AmelioFileConversationStore($storage);
    $AI = new Amelio($store);
    $AI->registerAdapter(new AmelioSmokeAdapter());

    amelioAssert($AI->getName() === 'Amelio', 'framework initializes');
    amelioAssert(Amelio::instance() === $AI, 'shared instance resolves');

    $AI->registerModel('smoke.default', 'smoke', 'smoke-model');
    amelioAssert($AI->models()->get('smoke.default')['model_id'] === 'smoke-model', 'model registry resolves model');

    $AI->registerAgent('smoke-agent', ['model_key' => 'smoke.default']);
    $agent = $AI->agent('smoke-agent');
    amelioAssert($agent->run('hello') === 'smoke:hello', 'agent dispatches through provider adapter');

    $conversation = $AI->createConversation('owner-1', ['title' => 'Smoke test']);
    $conversationId = $conversation['id'];
    $AI->conversations()->appendMessage($conversationId, 'owner-1', 'user', 'persist me');

    amelioAssert($AI->conversations()->get($conversationId, 'owner-1')['messages'][0]['content'] === 'persist me', 'conversation can be retrieved by owner');
    amelioAssert($AI->conversations()->get($conversationId, 'owner-2') === null, 'conversation is isolated by owner');

    $reopened = new AmelioConversationManager(new AmelioFileConversationStore($storage));
    amelioAssert($reopened->get($conversationId, 'owner-1') !== null, 'conversation persists across store instances');

    $AI->registerTool(new AmelioSmokeTool());
    $AI->registerAgent('smoke-tool-agent', [
        'provider' => 'smoke',
        'model' => 'smoke-model',
        'tools' => ['echo'],
    ]);
    amelioAssert($AI->agent('smoke-tool-agent')->run('use the echo tool') === 'tool-cycle-ok', 'agent executes an explicitly allowed model-requested tool');

    $GLOBALS['TASK_ENGINE'] = new JX_TaskEngine();
    $taskResult = $AI->runTask('smoke-agent', 'task prompt');
    amelioAssert($taskResult === 'smoke:task prompt', 'Amelio task bridge uses the existing Task Engine');

    amelioAssert($AI->conversations()->delete($conversationId, 'owner-1') === true, 'conversation can be deleted by its owner');
    amelioAssert($AI->conversations()->get($conversationId, 'owner-1') === null, 'deleted conversation is no longer retrievable');

    echo PHP_EOL . "Amelio smoke tests completed successfully." . PHP_EOL;
} finally {
    if (is_dir($storage)) {
        foreach (glob($storage . DIRECTORY_SEPARATOR . '*') ?: [] as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        @rmdir($storage);
    }
}
