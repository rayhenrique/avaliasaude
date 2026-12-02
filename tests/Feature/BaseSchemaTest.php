<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BaseSchemaTest extends TestCase
{
    public function test_departments_has_the_base_columns_and_indexes(): void
    {
        $this->assertBaseColumns('departments', [
            'id' => ['bigint unsigned', false, null, true],
            'name' => ['varchar(120)', false, null, false],
            'code' => ['varchar(30)', true, null, false],
            'is_active' => ['tinyint(1)', false, '1', false],
            'created_at' => ['timestamp', true, null, false],
            'updated_at' => ['timestamp', true, null, false],
            'deleted_at' => ['timestamp', true, null, false],
        ]);
        $this->assertBaseIndexes('departments', [
            'id' => [true, true],
            'name' => [true, false],
            'code' => [true, false],
            'is_active' => [false, false],
        ]);
    }

    public function test_job_titles_has_the_base_columns_and_indexes(): void
    {
        $this->assertBaseColumns('job_titles', [
            'id' => ['bigint unsigned', false, null, true],
            'name' => ['varchar(120)', false, null, false],
            'description' => ['text', true, null, false],
            'is_active' => ['tinyint(1)', false, '1', false],
            'created_at' => ['timestamp', true, null, false],
            'updated_at' => ['timestamp', true, null, false],
            'deleted_at' => ['timestamp', true, null, false],
        ]);
        $this->assertBaseIndexes('job_titles', [
            'id' => [true, true],
            'name' => [true, false],
            'is_active' => [false, false],
        ]);
    }

    public function test_users_keeps_original_fields_and_adds_profile_columns(): void
    {
        $this->assertBaseColumns('users', [
            'id' => ['bigint unsigned', false, null, true],
            'name' => ['varchar(150)', false, null, false],
            'email' => ['varchar(150)', false, null, false],
            'email_verified_at' => ['timestamp', true, null, false],
            'password' => ['varchar(255)', false, null, false],
            'remember_token' => ['varchar(100)', true, null, false],
            'created_at' => ['timestamp', true, null, false],
            'updated_at' => ['timestamp', true, null, false],
            'role' => ['varchar(20)', false, null, false],
            'department_id' => ['bigint unsigned', true, null, false],
            'approval_status' => ['varchar(20)', false, 'approved', false],
            'approved_by' => ['bigint unsigned', true, null, false],
            'approved_at' => ['timestamp', true, null, false],
            'rejection_reason' => ['varchar(255)', true, null, false],
            'is_active' => ['tinyint(1)', false, '1', false],
        ]);
    }

    public function test_users_keeps_unique_email_and_has_one_index_per_profile_key(): void
    {
        $this->assertBaseIndexes('users', [
            'id' => [true, true],
            'email' => [true, false],
            'role' => [false, false],
            'department_id' => [false, false],
            'approval_status' => [false, false],
            'approved_by' => [false, false],
            'is_active' => [false, false],
        ]);
    }

    public function test_user_profile_foreign_keys_are_cleared_on_deletion(): void
    {
        $foreignKeys = array_column(Schema::getForeignKeys('users'), null, 'name');

        foreach ([
            'users_department_id_foreign' => ['department_id', 'departments'],
            'users_approved_by_foreign' => ['approved_by', 'users'],
        ] as $name => [$column, $referencedTable]) {
            $this->assertArrayHasKey($name, $foreignKeys);
            $foreignKey = $foreignKeys[$name];

            $this->assertSame([$column], $foreignKey['columns']);
            $this->assertSame('avaliasaude_test', $foreignKey['foreign_schema']);
            $this->assertSame($referencedTable, $foreignKey['foreign_table']);
            $this->assertSame(['id'], $foreignKey['foreign_columns']);
            $this->assertSame('set null', $foreignKey['on_delete']);
        }
    }

    /** @param array<string, array{string, bool, ?string, bool}> $expectedColumns */
    private function assertBaseColumns(string $table, array $expectedColumns): void
    {
        $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        $columns = array_column(Schema::getColumns($table), null, 'name');

        foreach ($expectedColumns as $name => $expected) {
            $this->assertArrayHasKey($name, $columns, "Missing column: {$table}.{$name}");
            $column = $columns[$name];

            $this->assertSame(
                $expected,
                [$column['type'], $column['nullable'], $column['default'], $column['auto_increment']],
                "Unexpected type, nullability, default or auto-increment: {$table}.{$name}",
            );
        }
    }

    /** @param array<string, array{bool, bool}> $expectedIndexes */
    private function assertBaseIndexes(string $table, array $expectedIndexes): void
    {
        $indexes = Schema::getIndexes($table);

        foreach ($expectedIndexes as $column => $expected) {
            $matchingIndexes = array_values(array_filter(
                $indexes,
                static fn (array $index): bool => $index['columns'] === [$column],
            ));

            $this->assertCount(1, $matchingIndexes, "Expected one index on {$table}.{$column}");
            $this->assertSame(
                $expected,
                [$matchingIndexes[0]['unique'], $matchingIndexes[0]['primary']],
                "Unexpected index uniqueness or primary key: {$table}.{$column}",
            );
        }
    }
}
