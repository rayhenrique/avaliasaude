<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EmployeeAndQuestionnaireSchemaTest extends TestCase
{
    public function test_employees_has_unique_cpf_and_restricts_deletion_of_its_department_and_job_title(): void
    {
        $this->assertColumns('employees', [
            'id' => ['bigint unsigned', false, null, true],
            'cpf' => ['char(11)', false, null, false],
            'name' => ['varchar(150)', false, null, false],
            'department_id' => ['bigint unsigned', false, null, false],
            'job_title_id' => ['bigint unsigned', false, null, false],
            'registration_number' => ['varchar(50)', true, null, false],
            'is_active' => ['tinyint(1)', false, '1', false],
            'created_by' => ['bigint unsigned', true, null, false],
            'created_at' => ['timestamp', true, null, false],
            'updated_at' => ['timestamp', true, null, false],
            'deleted_at' => ['timestamp', true, null, false],
        ]);

        $this->assertIndexes('employees', [
            'id' => [true, true],
            'cpf' => [true, false],
            'name' => [false, false],
            'department_id' => [false, false],
            'job_title_id' => [false, false],
            'is_active' => [false, false],
            'created_by' => [false, false],
        ]);

        $this->assertForeignKeys('employees', [
            'department_id' => ['departments', 'restrict'],
            'job_title_id' => ['job_titles', 'restrict'],
            'created_by' => ['users', 'set null'],
        ]);
    }

    public function test_templates_support_nullable_scopes_and_uniqueness_for_active_models(): void
    {
        $this->assertColumns('evaluation_templates', [
            'id' => ['bigint unsigned', false, null, true],
            'title' => ['varchar(160)', false, null, false],
            'job_title_id' => ['bigint unsigned', true, null, false],
            'department_id' => ['bigint unsigned', true, null, false],
            'active_job_scope' => ['bigint unsigned', true, null, false],
            'active_department_scope' => ['bigint unsigned', true, null, false],
            'is_active' => ['tinyint(1)', false, '1', false],
            'created_by' => ['bigint unsigned', true, null, false],
            'created_at' => ['timestamp', true, null, false],
            'updated_at' => ['timestamp', true, null, false],
            'deleted_at' => ['timestamp', true, null, false],
        ]);

        $this->assertIndexes('evaluation_templates', [
            'id' => [true, true],
            'job_title_id,department_id,is_active' => [false, false],
            'active_job_scope,active_department_scope' => [true, false],
            'department_id' => [false, false],
            'is_active' => [false, false],
            'created_by' => [false, false],
        ]);

        $this->assertForeignKeys('evaluation_templates', [
            'job_title_id' => ['job_titles', 'restrict'],
            'department_id' => ['departments', 'restrict'],
            'created_by' => ['users', 'set null'],
        ]);
    }

    public function test_questions_cascade_on_template_deletion_and_have_no_soft_delete_column(): void
    {
        $this->assertColumns('template_questions', [
            'id' => ['bigint unsigned', false, null, true],
            'evaluation_template_id' => ['bigint unsigned', false, null, false],
            'question_text' => ['text', false, null, false],
            'helper_text' => ['varchar(255)', true, null, false],
            'sort_order' => ['smallint unsigned', false, '1', false],
            'is_active' => ['tinyint(1)', false, '1', false],
            'created_at' => ['timestamp', true, null, false],
            'updated_at' => ['timestamp', true, null, false],
        ]);

        $this->assertIndexes('template_questions', [
            'id' => [true, true],
            'evaluation_template_id' => [false, false],
        ]);

        $this->assertForeignKeys('template_questions', [
            'evaluation_template_id' => ['evaluation_templates', 'cascade'],
        ]);
    }

    public function test_related_tables_all_use_innodb(): void
    {
        $tables = array_column(Schema::getTables(DB::connection()->getDatabaseName()), 'engine', 'name');

        foreach (['departments', 'job_titles', 'users', 'employees', 'evaluation_templates', 'template_questions'] as $table) {
            $this->assertSame('InnoDB', $tables[$table] ?? null, $table);
        }
    }

    public function test_new_tables_start_empty(): void
    {
        foreach (['employees', 'evaluation_templates', 'template_questions'] as $table) {
            $this->assertDatabaseEmpty($table);
        }
    }

    /** @param array<string, array{string, bool, ?string, bool}> $expected */
    private function assertColumns(string $table, array $expected): void
    {
        $actual = [];
        foreach (Schema::getColumns($table) as $column) {
            $actual[$column['name']] = [$column['type'], $column['nullable'], $column['default'], $column['auto_increment']];
        }

        ksort($expected);
        ksort($actual);
        $this->assertSame($expected, $actual, $table);
    }

    /** @param array<string, array{bool, bool}> $expected */
    private function assertIndexes(string $table, array $expected): void
    {
        $actual = [];
        foreach (Schema::getIndexes($table) as $index) {
            $columns = implode(',', $index['columns']);
            $this->assertArrayNotHasKey($columns, $actual, "Duplicate index in {$table}: {$columns}");
            $actual[$columns] = [$index['unique'], $index['primary']];
        }

        ksort($expected);
        ksort($actual);
        $this->assertSame($expected, $actual, $table);
    }

    /** @param array<string, array{string, string}> $expected */
    private function assertForeignKeys(string $table, array $expected): void
    {
        $actual = [];
        $database = DB::connection()->getDatabaseName();
        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            $columns = implode(',', $foreignKey['columns']);
            $this->assertArrayNotHasKey($columns, $actual, "Duplicate foreign key in {$table}: {$columns}");
            $this->assertSame($database, $foreignKey['foreign_schema'], $table);
            $this->assertSame(['id'], $foreignKey['foreign_columns'], $table);
            $actual[$columns] = [$foreignKey['foreign_table'], $foreignKey['on_delete']];
        }

        ksort($expected);
        ksort($actual);
        $this->assertSame($expected, $actual, $table);
    }
}
