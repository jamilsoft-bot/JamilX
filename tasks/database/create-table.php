<?php

/**
 * Create a database table using the JamilX database helper.
 *
 * Input:
 * [
 *     'table' => 'students',
 *     'columns' => [
 *         ['name' => 'name', 'type' => 'VARCHAR', 'length' => 120],
 *         ['name' => 'age', 'type' => 'INT'],
 *         ['name' => 'active', 'type' => 'TINYINT', 'length' => 1]
 *     ]
 * ]
 *
 * The framework helper automatically adds an auto-incrementing id and a
 * created date column to every table.
 */
class JX_CreateTableTask extends JX_Task implements JX_TaskI
{
    protected function handle()
    {
        $input = $this->getInput();

        if (!is_array($input)) {
            throw new InvalidArgumentException('Create-table input must be an array.');
        }

        $tableName = isset($input['table']) ? $input['table'] : null;
        $columns = isset($input['columns']) ? $input['columns'] : null;

        if (!$this->isValidIdentifier($tableName)) {
            throw new InvalidArgumentException('A valid table name is required.');
        }

        if (!is_array($columns) || count($columns) === 0) {
            throw new InvalidArgumentException('At least one column definition is required.');
        }

        $definitions = [];
        $seen = [];

        foreach ($columns as $column) {
            if (!is_array($column) ||
                !$this->isValidIdentifier(isset($column['name']) ? $column['name'] : null)) {
                throw new InvalidArgumentException('Each column requires a valid name.');
            }

            $name = $column['name'];
            $key = strtolower($name);

            if ($key === 'id' || $key === 'date' || isset($seen[$key])) {
                throw new InvalidArgumentException(
                    'Column names must be unique and cannot use the reserved names id or date.'
                );
            }
            $seen[$key] = true;

            $type = strtoupper(isset($column['type']) ? $column['type'] : '');
            $allowedTypes = [
                'INT', 'BIGINT', 'SMALLINT', 'TINYINT',
                'VARCHAR', 'CHAR', 'TEXT', 'LONGTEXT',
                'DATE', 'DATETIME', 'TIMESTAMP',
                'DECIMAL', 'FLOAT', 'DOUBLE', 'BOOLEAN'
            ];

            if (!in_array($type, $allowedTypes, true)) {
                throw new InvalidArgumentException('Unsupported SQL column type: ' . $type);
            }

            $definition = '`' . $name . '` ' . $type;
            $length = isset($column['length']) ? $column['length'] : null;

            if (in_array($type, ['VARCHAR', 'CHAR', 'DECIMAL'], true)) {
                if ($type === 'DECIMAL') {
                    if (!is_string($length) ||
                        !preg_match('/^[0-9]{1,2},[0-9]{1,2}$/', $length)) {
                        throw new InvalidArgumentException('DECIMAL columns require length in the form "10,2".');
                    }
                    $parts = array_map('intval', explode(',', $length));
                    if ($parts[0] < 1 || $parts[0] > 65 ||
                        $parts[1] > 30 || $parts[1] > $parts[0]) {
                        throw new InvalidArgumentException('Invalid DECIMAL precision or scale.');
                    }
                    $definition .= '(' . $parts[0] . ',' . $parts[1] . ')';
                } else {
                    if (!is_int($length) || $length < 1 ||
                        $length > ($type === 'VARCHAR' ? 65535 : 255)) {
                        throw new InvalidArgumentException($type . ' columns require a valid integer length.');
                    }
                    $definition .= '(' . $length . ')';
                }
            } elseif ($length !== null) {
                throw new InvalidArgumentException('Length is not accepted for ' . $type . ' columns.');
            }

            $nullable = isset($column['nullable']) ? $column['nullable'] : true;
            if (!is_bool($nullable)) {
                throw new InvalidArgumentException('Column nullable must be a boolean.');
            }

            $definition .= $nullable ? ' NULL' : ' NOT NULL';
            $definitions[] = $definition;
        }

        // Use the framework's existing table helper to preserve its standard
        // id and date columns and its established database connection.
        if (!function_exists('Create_db_table')) {
            throw new LogicException('The JamilX database table helper is not loaded.');
        }

        $created = Create_db_table(implode(', ', $definitions), $tableName);

        if ($created !== true) {
            throw new RuntimeException('The database table could not be created.');
        }

        return [
            'created' => true,
            'table' => $tableName,
            'columns' => array_keys($seen),
            'added_columns' => ['id', 'date']
        ];
    }

    /**
     * Restrict SQL identifiers to simple ASCII names before quoting them.
     */
    private function isValidIdentifier($value)
    {
        return is_string($value) &&
            preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $value) === 1;
    }
}
