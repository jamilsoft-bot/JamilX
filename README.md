# JamilX Framework Documentation

JamilX is a lightweight PHP SaaS framework that uses a Service/Action/Container/Prototype structure, modular Apps, and a simple, file-based autoloading system. It runs directly from the repository root (no `public/` folder) and uses Apache rewrite rules to route every request through `index.php`.

> **Important:** JamilX does **not** use Composer. The framework loads classes by scanning `prototypes/`, `services/`, and `actions/` from `autoload.php`.

<!-- Source: index.php, session.php, init.php, autoload.php, .htaccess. -->

## 1) What JamilX Is

JamilX uses four core building blocks:

| Term | What it is | Where it lives |
| --- | --- | --- |
| **Service** | Controller-like class that owns a URL section. | `services/` |
| **Action** | Handler class (or function) called by a Service. | `actions/` |
| **Container** | View template rendered by Services or Actions. | `containers/` |
| **Prototype** | Data helper / DB helper. | `prototypes/` |

Source:  services/, actions/, containers/, prototypes/.

JamilX also supports **Apps**, which are modular packages loaded from `Apps/<app>/` with their own services, actions, containers, and prototypes.

## 2) Quick Start

### A) Installer Wizard (recommended)

1. Open the installer in your browser:
   ```bash
   http://your-domain/installer
   ```
2. Follow the steps.:
  



### B) CLI Setup (manual path)

1. Ensure `.env` exists in the root and has DB settings.
2. Run environment checks:
   ```bash
   php jamilx doctor
   ```
3. Start local server:
   ```bash
   php jamilx serve
   ```
4. (Optional) Run migrations and seeders:
   ```bash
   php jamilx db:migrate
   php jamilx db:seed
   ```

<!-- Source: .env, console/commands/JX_CommandDoctor.php, console/commands/JX_CommandServe.php, console/commands/JX_CommandDbMigrate.php, console/commands/JX_CommandDbSeed.php. -->

## 3) Requirements

- PHP **8.1+** (required for Fiber-based cooperative task scheduling)
- Extensions: `mysqli`, `json`, `mbstring`
- Apache rewrite enabled (see `.htaccess`)
- MySQL/MariaDB

<!-- Source: installer/includes/installer_logic.php, .htaccess. -->

## 4) Folder Structure Overview

| Path | Purpose |
| --- | --- |
| `index.php` | Entry point (loads `session.php` → `init.php`) |
| `core/` | Core framework classes and configs |
| `services/` | Service classes (routing targets) |
| `actions/` | Action handlers (often `JX_Action` classes) |
| `containers/` | View templates |
| `prototypes/` | Data/DB helper functions |
| `Apps/` | Modular apps (installed via DB) |
| `installer/` | Installer wizard |
| `database/` | Migrations, seeders, SQL |
| `docs/` | Static HTML documentation site |
| `logs/` | Error log output |
| `data/` | Runtime storage (lock files and other application data) |

<!-- Source: repository tree, index.php, init.php, services/, actions/, containers/, prototypes/. -->

## 5) Routing Basics

- Apache rewrites `/<path>` into `index.php?route=<path>`.
- `route` is split on `/` and the **first segment** becomes the Service class name.
- `action` is a query string parameter (e.g., `?route=dashboard&action=home`).

Examples:

```text
/                → index.php?route=
/dashboard       → index.php?route=dashboard
/dashboard?action=home
```

Special case: `/admin/blog` is routed to the `blog` Service.

<!-- Source: .htaccess, core/classes/route-class.php, core/classes/url-class.php, route/http.php. -->

## 6) Configuration

- `.env` is parsed with `parse_ini_file()`.
- `MODE` selects the bootstrap class (`Development`, `Production`, `Maintainance`).
- `.env` is created by the installer and stores DB credentials.
<!-- 
> **Legacy note:** `conf.php` still points to `system/configs`. Those paths are legacy references; the current folder is `core/configs/`. -->
<!-- 
Source: core/etc/vars.php, core/hooks/init.php, bootstrap/*.php, conf.php, installer/includes/installer_logic.php. -->

## 7) Core Concepts (with minimal examples)

### Service

**What it is:** A controller-like class for a URL entry.  
**Where it lives:** `services/`  
**Minimal example:**
```php
class Billing extends JX_Serivce implements JX_service
{
    public function main()
    {
        include "containers/billing/index.php";
    }
}
```
**How to run/test:** Visit `/billing` in the browser.

<!-- Source: core/base/core-classes.php, console/stubs/service.stub, services/. -->

### Action

**What it is:** A handler class invoked by a Service.  
**Where it lives:** `actions/`  
**Minimal example:**
```php
class Products extends JX_Action implements JX_ActionI
{
    public function getAction()
    {
        // Handle the requested application action.
    }
}
```
**How to run/test:** Trigger via a Service method or container that calls `$action->getAction()`.

<!-- Source: core/base/core-classes.php. -->

### Container

**What it is:** A view template (HTML/PHP).  
**Where it lives:** `containers/`  
**Minimal example:**
```php
<div>
  <h1>My Container</h1>
</div>
```
**How to run/test:** Include it from a Service or Action.

<!-- Source: console/stubs/container.stub, containers/. -->

### Prototype

**What it is:** Data/DB helper functions or a helper class.  
**Where it lives:** `prototypes/`  
**Minimal example:**
```php
function blog_get_categories()
{
    return blog_db()->query("SELECT * FROM blog_categories");
}
```
**How to run/test:** Call the helper function from a Service or Action.

Source: prototypes/blog.php.

## 8) CLI Overview

The CLI entrypoint is `jamilx` (run with `php jamilx <command>`).

Common commands:

| Command | Description |
| --- | --- |
| `about` | Show framework and environment info |
| `list` | List available commands |
| `help` | Display help for a command |
| `doctor` | Check requirements, permissions, DB |
| `serve` | Start PHP built-in server |
| `completion:bash` | Generate bash completion script |
| `completion:zsh` | Generate zsh completion script |
| `make:service` | Generate a Service |
| `make:action` | Generate an Action |
| `make:container` | Generate a Container |
| `make:prototype` | Generate a Prototype |
| `make:module` | Scaffold Service/Action/Container/Prototype |
| `create:app` | Create an App under `Apps/` |
| `App:service` | Generate a Service within an App |
| `App:action` | Generate an Action within an App |
| `App:container` | Generate a Container within an App |
| `App:module` | Scaffold a module within an App |
| `db:migrate` | Run migrations |
| `db:seed` | Run seeders |
| `db:status` | Migration status |
| `db:rollback` | Roll back latest batch |
| `logs:tail` | Tail `logs/errors.log` |
| `cache:clear` | Clear framework cache directories |

Source: jamilx, console/commands/*.

## 9) Database

- DB settings come from `.env` (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`).
- Installer runs `installer/sql.sql` to build base tables.
- Migrations live in `database/migrations`.
- Seeders live in `database/seeders`.
<!-- 
Source: core/configs/databases.php, installer/sql.sql, database/migrations, database/seeders/README.md. -->

## 10) Security Notes

- Sessions start in `session.php`.
- API keys, CORS allowlist, and rate limiting are enforced in the API service.
- `installed.lock` blocks re-running the installer.

Source: session.php, services/api.php, installer/index.php.

## 11) Deployment Notes

- The **repository root is the webroot**. Do not move files into `public/`.
- Ensure `.htaccess` rewrite rules are active.
- Make `logs/` and `data/` writable.

Source: .htaccess, console/commands/JX_CommandDoctor.php.

## 12) Troubleshooting

- **Missing `.env`:** Create it manually ( `.env.example` in repo).
- **Rewrite not working:** Confirm Apache mod_rewrite + `.htaccess` are enabled.
- **`conf.php` missing:** Run installer or create the file manually.
- **`installed.lock` present:** Remove `data/installed.lock` to re-run installer.

<!-- Source: bootstrap/*.php, containers/needs/n001.php, installer/index.php. -->

## 13) API Service

- `services/api.php` is the single entry point for JSON API requests.
- `/api/v1` is the current API version; API-enabled Action classes expose `getApi()` for dispatch.
- `/api/v1/health` returns a health payload without requiring an API key.

<!-- Source: services/api.php, core/classes/api-class.php. -->

## 14) Documentation

- The static documentation site lives in `docs/` (open `docs/index.html` in a browser).

## 15) Contributing / License

- Contributing guidelines: contact myakububauchi@gmail.com
- License: Dual License 


## 16) What's New in v1.1

- Added AppDev integrated code editor routes: `?serve=appdev&action=editor` and `?serve=appdev&action=editor-api`.
- Added secure file operations with admin-only access, CSRF token checks, extension allowlist, and size limits for editable files.
- Added commercial docs landing page for Jamilsoft online SaaS builder bundles (Personal, Enterprise, Education/School).
- Added MIT license at repository root.

See `RELEASE_NOTES_v1.1.md` for full release details.


## 17) Task Engine

The Task Engine resolves PHP function and class tasks declared under `tasks/`.
Services and Actions can call the global `$TASK_ENGINE` instance.

A task entry uses a task name and optional input:

```php
$tasks = [
    ['name' => 'ValidateRequest', 'input' => $request],
    ['name' => 'SaveRecord', 'input' => $record],
];

$results = $TASK_ENGINE->sequential($tasks);
```

Execution methods:

- `sequential($tasks)`: executes entries in order.
- `parallel($tasks)`: uses cooperative PHP Fibers. A task must call `Fiber::suspend()` at appropriate points to yield control; blocking operations do not become concurrent automatically.
- `stepByStep($steps)`: executes ordered stages. Each stage is an array of task entries; the next stage starts after the current stage completes.
- `linked($tasks)`: executes tasks when their `depends_on` task IDs have completed. Each entry requires a unique `id`.

All four methods return task results. Fiber-based methods require PHP 8.1 or newer.

### Passing results between linked tasks

A linked task receives the results of its completed dependencies in its optional
second `$context` argument. The original `$input` value remains unchanged.
The context includes the current `task_id` and a `dependencies` map keyed by
dependency ID. Independent tasks receive an empty dependency map.

```php
function ValidateAccount($input, $context = [])
{
    return ['validated' => true, 'account' => $input];
}

function CreateAccount($input, $context = [])
{
    $validation = $context['dependencies']['validate'];
    if (!$validation['validated']) {
        throw new RuntimeException('Account validation failed.');
    }

    return ['created' => true, 'account' => $validation['account']];
}

$results = $TASK_ENGINE->linked([
    ['id' => 'validate', 'name' => 'ValidateAccount', 'input' => $account],
    [
        'id' => 'create',
        'name' => 'CreateAccount',
        'input' => null,
        'depends_on' => ['validate'],
    ],
]);
```

Class tasks can receive the same context through
`execute($input, $context = [])`. Existing tasks that only declare one
argument remain usable; tasks can ignore context when they do not need it.

### Task execution reports

`run($taskName, $input)` continues to return the task's original value and
throws when resolution or execution fails. Use `runWithReport()` when the
caller needs a structured success/failure result without an exception leaving
the call:

```php
$report = $TASK_ENGINE->runWithReport('CreateAccount', $input);

if ($report['success']) {
    $account = $report['result'];
} else {
    $message = $report['error']['message'];
    $exception = $report['exception']; // Original Throwable, if inspection is needed.
}
```

A report contains `success`, `task`, `result`, `error`, and `exception`.
On success, `result` contains the task's unchanged return value and the error
fields are null. On failure, `result` is null, `error` contains the underlying
exception type and message, and `exception` retains the caught Throwable.
The report method does not log, retry, roll back, or apply approval rules; those
decisions remain with the caller. Existing execution methods keep their current
return values and fail-fast exception behavior.


### Batch execution reports

The report variants collect per-task outcomes instead of stopping at the first task failure:

- `sequentialWithReport($tasks)`: continues to later entries after a failure.
- `parallelWithReport($tasks)`: collects each Fiber task's report while allowing other tasks to finish.
- `stepByStepWithReport($steps)`: reports each stage and continues with later stages after failures.
- `linkedWithReport($tasks)`: continues independent branches; tasks depending on a failed or skipped task are marked with `skipped => true` and are not executed.

Each executed task report contains `success`, `task`, `result`, `error`, and `exception`. Linked reports are keyed by task ID and also include `task_id`. In linked report mode, successful dependency return values are passed to downstream tasks through `context['dependencies']`, matching the normal linked execution contract. A skipped task has a `DependencyFailed` error and lists the failed dependency IDs. These methods do not retry, roll back, or log failures. The original `sequential()`, `parallel()`, `stepByStep()`, and `linked()` methods retain their fail-fast behavior and existing return values.


### Execution lifecycle status

Report executions receive an `execution_id` and are tracked in memory by the Task Engine. Each task moves through `pending`, `running`, and a terminal state: `completed`, `failed`, or `skipped`. The overall execution state is `running`, `completed`, `failed`, or `completed_with_skips`.

Use `getExecutionStatus($executionId)` to retrieve the current snapshot, including task states and timestamps. It returns `null` for an unknown ID. Use `clearExecutionStatus($executionId)` to remove a finished execution from memory; active executions cannot be cleared. The registry is process-local and is not persisted across requests or server restarts. Callers that need cross-request tracking should store the returned execution ID and status snapshots in their own storage.

### Task Engine responsibility and caller policies

The Task Engine is an execution and coordination component, not an authorization
system. It does not impose a fixed task allowlist, approval workflow, role model,
or operation-specific permission rules.

Services and Actions decide which task names an agent or other caller may request.
They may validate inputs, check permissions, request approval, or apply other
application-specific rules before calling the engine. Those rules remain with
the caller rather than being hard-coded into the Task Engine.

Task implementations own the operations they perform. A task that needs another
task must invoke it through the engine, for example:

```php
function PrepareAccount($input)
{
    global $TASK_ENGINE;

    $validated = $TASK_ENGINE->run('ValidateAccount', $input);
    return $TASK_ENGINE->run('CreateAccount', $validated);
}
```

The engine's built-in boundary is task discovery: named task functions and classes
must be declared by PHP files under `tasks/`. The engine does not police the
internal file-system or database operations performed by task code; callers and
task implementations can apply the policies appropriate to their application.
