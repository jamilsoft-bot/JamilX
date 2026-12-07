# JamilX Tasks

Class-based tasks use the `JX_TaskI` interface and `JX_Task` base class, both loaded from `core/base/core-classes.php`.

## Create a task

Create a PHP file anywhere under the root `tasks/` directory. The class name is the task name resolved by the Task Engine.

```php
<?php

class CreateInvoiceTask extends JX_Task implements JX_TaskI
{
    protected function handle()
    {
        $invoice = $this->getInput();
        $context = $this->getContext();

        // Perform this task's operation.
        return ['created' => true, 'invoice' => $invoice];
    }
}
```

The class must be instantiable without constructor arguments. Put the task operation in the protected `handle()` method; the inherited public `execute($input, $context = [])` method is the Task Engine entrypoint.

## Database table creation task

JamilX includes `JX_CreateTableTask` in `tasks/database/create-table.php`. It creates a MySQL table through the existing `Create_db_table()` helper.

```php
$result = $TASK_ENGINE->run('JX_CreateTableTask', [
    'table' => 'students',
    'columns' => [
        ['name' => 'name', 'type' => 'VARCHAR', 'length' => 120, 'nullable' => false],
        ['name' => 'age', 'type' => 'INT'],
        ['name' => 'active', 'type' => 'TINYINT', 'length' => 1]
    ]
]);
```

Supported types: `INT`, `BIGINT`, `SMALLINT`, `TINYINT`, `VARCHAR`, `CHAR`, `TEXT`, `LONGTEXT`, `DATE`, `DATETIME`, `TIMESTAMP`, `DECIMAL`, `FLOAT`, `DOUBLE`, and `BOOLEAN`.

The task validates table and column identifiers and accepts structured column definitions rather than raw SQL fragments. The framework helper automatically adds an auto-incrementing `id` column and a `date` timestamp column. The configured database connection from `.env` must be available.

## Run it from the architecture

Services, Actions, and Prototypes can call the engine using the same interface:

```php
$result = $TASK_ENGINE->run('CreateInvoiceTask', $invoice);
```

Tasks can call other tasks through the base class helper:

```php
$result = $this->runTask('ValidateInvoiceTask', $this->getInput());
```

The current task context is forwarded by default. An explicit third argument to `runTask()` replaces that context.

## Contract

- `JX_TaskI` defines the public `execute()` contract.
- `JX_Task` stores input and context, then delegates to `handle()`.
- Concrete task classes implement `handle()` and do not need a constructor.
- The task return value is returned unchanged by `$TASK_ENGINE->run()`.
- Function-based tasks remain supported; this base class is the standard structure for class-based tasks.
- Services and Actions decide when and which tasks to expose. Prototypes remain data/database helpers and can invoke tasks through the engine when orchestration is needed.
- Task-to-task calls should go through `runTask()` or `$TASK_ENGINE->run()`, not direct method calls on another task class.

See `tasks/demo/demo.php` for a minimal example.


## Extension inspection tasks

The following extension-specific tasks use the same executable class contract:

| Task class | File | Purpose |
|---|---|---|
| `JXPDF_InspectTask` | `tasks/pdf/inspect.php` | Checks that the expected JXPDF source and documentation files exist and are readable. |
| `JXMailer_InspectTask` | `tasks/jxmailer/inspect.php` | Checks that the expected JXMailer source and documentation files exist and are readable. |

Run either task through the engine:

```php
$pdfReport = $TASK_ENGINE->run('JXPDF_InspectTask');
$mailerReport = $TASK_ENGINE->run('JXMailer_InspectTask');
```

Both tasks return structured reports. They perform filesystem structure checks only. PHP syntax checks, PDF generation, SMTP/IMAP protocol tests, MIME validation, and controlled delivery are explicitly reported as not run; these tasks must not be treated as runtime verification or release approval.

The `tasks/pdf/TASKS.md` and `tasks/jxmailer/TASKS.md` files are engineering checklists derived from the extension improvement plans. They are documentation, not Task Engine entrypoints. Executable class-based tasks must be PHP files that follow the `JX_TaskI` / `JX_Task` contract described above.
