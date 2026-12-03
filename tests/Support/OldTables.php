<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;

/**
 * A small invented copy of the old tables, with the structure of production.
 */
trait OldTables
{
    /** @var array<int, string> */
    protected array $connectionsToTransact = ['mysql', 'legacy'];

    private static bool $oldTablesExist = false;

    // Creating a table ends an open transaction, so the old tables come before it.
    public function beginDatabaseTransaction(): void
    {
        if (! self::$oldTablesExist) {
            DB::connection('legacy')->unprepared('SET FOREIGN_KEY_CHECKS = 0;'.preg_replace(
                '/^CREATE TABLE (`\w+`)/m', 'DROP TABLE IF EXISTS $1; $0', file_get_contents(base_path('tests/Fixtures/old-tables.sql')),
            ).'SET FOREIGN_KEY_CHECKS = 1;');
            self::$oldTablesExist = true;
        }

        parent::beginDatabaseTransaction();
    }

    /**
     * @param  array<string, mixed>  ...$rows
     */
    protected function oldRows(string $table, array ...$rows): void
    {
        foreach ($rows as $row) {
            DB::connection('legacy')->table($table)->insert($row);
        }
    }
}
