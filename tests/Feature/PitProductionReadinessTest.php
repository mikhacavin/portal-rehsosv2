<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PDOException;
use Tests\TestCase;

class PitProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seed_initializes_pit_without_accounts_or_sessions(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('roles', 4);
        $this->assertDatabaseCount('permissions', 28);
        $this->assertDatabaseCount('permission_role', 66);
        $this->assertDatabaseHas('roles', ['slug' => 'super_admin', 'is_system' => true, 'is_active' => true]);
        $this->assertDatabaseHas('work_units', ['code' => '690558', 'is_active' => true]);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('sessions', 0);
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
    }

    public function test_sqlite_reserves_the_write_lock_before_transaction_reads(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'pit-lock-');
        $config = array_replace(config('database.connections.sqlite'), ['database' => $path, 'busy_timeout' => 0]);
        config(['database.connections.pit_writer' => $config, 'database.connections.pit_competing_writer' => $config]);
        $writer = DB::connection('pit_writer');
        $competingWriter = DB::connection('pit_competing_writer');

        try {
            $writer->beginTransaction();

            try {
                $competingWriter->beginTransaction();
                $this->fail('The competing write transaction began while the first held the reservation.');
            } catch (PDOException $error) {
                $this->assertStringContainsString('database is locked', $error->getMessage());
            }

            $writer->rollBack();
            $competingWriter->beginTransaction();
            $this->assertSame(1, $competingWriter->transactionLevel());
        } finally {
            foreach ([$competingWriter, $writer] as $connection) {
                $connection->rollBack();
                DB::purge($connection->getName());
            }
            unlink($path);
        }
    }
}
