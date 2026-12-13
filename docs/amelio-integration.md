# Amelio Integration in JamilX

Amelio is a built-in JamilX framework component. The same shared instance is
available after framework initialization to Apps, services, actions, containers,
prototypes, and ordinary JamilX code.

No module-specific bootstrap, duplicate agent manager, or direct provider client
is required.

## Shared access

Use the shared framework accessor:

```php
$AI = JX_Amelio();
```

Convenience accessors are also available:

```php
$agent = JX_AmelioAgent('support-assistant');
$conversations = JX_AmelioConversations();
```

These functions return objects belonging to the same request-level Amelio
instance. Agent definitions and registered tools are shared within that
application request; conversation records are persisted by the configured
conversation store.

## Access from each JamilX component

The access pattern is intentionally identical in all component types.

### App

Call from the App entry file or an App class after JamilX has initialized:

```php
$AI = JX_Amelio();
$response = $AI->agent('support-assistant')->run('Help the user.');
```

### Service

```php
function service_assist($input, $context = [])
{
    return JX_AmelioAgent('support-assistant')->run(
        $input['message'],
        ['context' => $context]
    );
}
```

### Action

```php
function action_assist($input, $context = [])
{
    return JX_AmelioAgent('support-assistant')->run(
        $input['message'],
        ['context' => $context]
    );
}
```

### Container

```php
$AI = JX_Amelio();
$agent = $AI->agent('support-assistant');
$result = $agent->run('Summarize the current application state.');
```

### Prototype

```php
class ExamplePrototype
{
    public function assist($message)
    {
        return JX_AmelioAgent('support-assistant')->run($message);
    }
}
```

The examples illustrate access only. They do not prescribe a new structure for
Apps or modules, nor do they change how JamilX loads them.

## Configure an agent

Register agent definitions during App or application initialization, before
the agent is first used:

```php
$AI = JX_Amelio();

$AI->registerAgent('support-assistant', [
    'model_key' => 'gemini.default',
    'system_prompt' => 'You are a helpful application support assistant.'
]);
```

Provider credentials remain in the existing JamilX environment configuration.

## Conversations

Conversation ownership must be tied to the authenticated identity supplied by
the calling App/module. Never accept the owner ID directly from an untrusted
request field.

```php
$agent = JX_AmelioAgent('support-assistant');

$result = $agent->startConversation(
    $authenticatedUserId,
    'Hello Amelio!',
    ['title' => 'Support conversation']
);

$conversationId = $result['conversation_id'];

$next = $agent->runInConversation(
    $conversationId,
    $authenticatedUserId,
    'Continue from where we stopped.'
);
```

List, retrieve, and delete conversations through the shared manager:

```php
$manager = JX_AmelioConversations();

$list = $manager->listByOwner($authenticatedUserId);
$conversation = $manager->get($conversationId, $authenticatedUserId);
$manager->delete($conversationId, $authenticatedUserId);
```

## Task Engine

Amelio uses JamilX's existing Task Engine. It does not add a separate queue or
scheduler.

```php
$AI = JX_Amelio();

$result = $AI->runTask(
    'support-assistant',
    'Summarize the current application state.',
    [],
    ['source' => 'dashboard']
);
```

A conversation can also be continued through the Task Engine:

```php
$result = $AI->runConversationTask(
    'support-assistant',
    $conversationId,
    $authenticatedUserId,
    'Can you explain that further?'
);
```

Task execution is currently synchronous unless the surrounding application
provides its own execution mechanism.

## Storage extension point

The default implementation stores conversations as JSON files. A custom
backend can implement `AmelioConversationStore` and be supplied to Amelio:

```php
$AI = JX_Amelio();
$AI->setConversationStore(new ApplicationConversationStore());
```

This keeps the agent and conversation APIs independent of the persistence
technology. The default temporary-directory location is suitable for basic
cross-request persistence where the host preserves its temporary files; choose
a durable, private directory or database-backed implementation for production.

## Compatibility

- Amelio remains part of JamilX core.
- Existing App, service, action, container, and prototype loading is unchanged.
- The existing Task Engine remains the task execution owner.
- No database schema changes are introduced.
- New core classes remain in the existing flat `core/classes/` loader.
- New task implementation remains under `tasks/`, where the Task Engine
  discovers task classes.

## Regression checks

A standalone smoke-test script is included:

```bash
php tests/amelio-smoke.php
```

It uses mock provider and tool implementations, so it does not require API
keys, network access, or paid model calls. It checks framework initialization,
model and agent registration, provider dispatch, conversation ownership and
persistence, allowlisted tool execution, and the Task Engine bridge.

The GitHub Actions workflow at
`.github/workflows/amelio-regression.yml` runs PHP syntax checks and the smoke
tests on PHP 7.4 and PHP 8.4 for pushes and pull requests targeting
`JX-with-Amelio`. A green workflow run is required before treating these checks
as verified. These tests do not replace a full JamilX application runtime or
provider integration test.
