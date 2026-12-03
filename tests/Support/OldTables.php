<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A small invented copy of the old tables, with the structure of production.
 */
trait OldTables
{
    /** @var array<int, string> */
    protected array $connectionsToTransact = ['mysql', 'legacy'];

    // RefreshDatabase opens a transaction after this, and creating a table would end it.
    protected function afterRefreshingDatabase(): void
    {
        if (! Schema::connection('legacy')->hasTable('usuario')) {
            DB::connection('legacy')->unprepared('SET FOREIGN_KEY_CHECKS = 0;'
                .file_get_contents(base_path('tests/Fixtures/old-tables.sql'))
                .'SET FOREIGN_KEY_CHECKS = 1;');
        }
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
