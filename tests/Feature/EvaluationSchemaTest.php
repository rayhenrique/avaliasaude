<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EvaluationSchemaTest extends TestCase
{
    public function test_cycles_default_to_draft_and_keep_the_cycle_when_the_author_is_deleted(): void
    {
        $this->assertColumns('evaluation_cycles', [
            'id' => ['bigint unsigned', false, null, true],
            'name' => ['varchar(120)', false, null, false],
            'starts_at' => ['date', false, null, false],
            'ends_at' => ['date', false, null, false],
            'status' => ['varchar(20)', false, 'draft', false],
            'created_by' => ['bigint unsigned', true, null, false],
            'created_at' => ['timestamp', true, null, false],
            'updated_at' => ['timestamp', true, null, false],
        ]);

        $this->assertIndexes('evaluation_cycles', [
            'id' => [true, true],
            'starts_at' => [false, false],
            'ends_at' => [false, false],
            'status' => [false, false],
            'created_by' => [false, false],
        ]);

        $this->assertForeignKeys('evaluation_cycles', [
            'created_by' => ['users', 'set null'],
        ]);
    }

    public function test_evaluations_record_historical_fields_and_restrict_deletion_of_related_records(): void
    {
        $this->assertColumns('evaluations', [
            'id' => ['bigint unsigned', false, null, true],
            'evaluation_cycle_id' => ['bigint unsigned', false, null, false],
            'employee_id' => ['bigint unsigned', false, null, false],
            'evaluator_id' => ['bigint unsigned', false, null, false],
            'department_id' => ['bigint unsigned', false, null, false],
            'job_title_id' => ['bigint unsigned', false, null, false],
            'evaluation_template_id' => ['bigint unsigned', false, null, false],
            'average_score' => ['decimal(4,2)', false, null, false],
            'classification' => ['varchar(20)', false, null, false],
            'notes' => ['text', true, null, false],
            'submitted_at' => ['timestamp', false, null, false],
            'created_at' => ['timestamp', true, null, false],
            'updated_at' => ['timestamp', true, null, false],
        ]);

        $this->assertForeignKeys('evaluations', [
            'evaluation_cycle_id' => ['evaluation_cycles', 'restrict'],
            'employee_id' => ['employees', 'restrict'],
            'evaluator_id' => ['users', 'restrict'],
            'department_id' => ['departments', 'restrict'],
            'job_title_id' => ['job_titles', 'restrict'],
            'evaluation_template_id' => ['evaluation_templates', 'restrict'],
        ]);
    }

    public function test_evaluations_enforce_one_evaluation_per_cycle_and_employee(): void
    {
        $this->assertIndexes('evaluations', [
            'id' => [true, true],
            'evaluation_cycle_id,employee_id' => [true, false],
            'employee_id' => [false, false],
            'evaluator_id' => [false, false],
            'department_id' => [false, false],
            'job_title_id' => [false, false],
            'evaluation_template_id' => [false, false],
            'average_score' => [false, false],
            'classification' => [false, false],
        ]);

        $indexColumns = array_column(Schema::getIndexes('evaluations'), 'columns', 'name');
        $this->assertSame(['evaluation_cycle_id', 'employee_id'], $indexColumns['uq_cycle_employee'] ?? null);
    }

    public function test_answers_keep_question_snapshots_and_can_belong_to_an_archived_questionnaire(): void
    {
        $this->assertColumns('evaluation_answers', [
            'id' => ['bigint unsigned', false, null, true],
            'evaluation_id' => ['bigint unsigned', false, null, false],
            'evaluation_questionnaire_id' => ['bigint unsigned', true, null, false],
            'template_question_id' => ['bigint unsigned', true, null, false],
            'question_text_snapshot' => ['text', false, null, false],
            'question_order_snapshot' => ['smallint unsigned', true, null, false],
            'score' => ['tinyint unsigned', false, null, false],
            'created_at' => ['timestamp', true, null, false],
            'updated_at' => ['timestamp', true, null, false],
        ]);

        $this->assertIndexes('evaluation_answers', [
            'id' => [true, true],
            'evaluation_id' => [false, false],
            'evaluation_questionnaire_id' => [false, false],
            'template_question_id' => [false, false],
        ]);

        $this->assertForeignKeys('evaluation_answers', [
            'evaluation_id' => ['evaluations', 'cascade'],
            'evaluation_questionnaire_id' => ['evaluation_questionnaires', 'cascade'],
            'template_question_id' => ['template_questions', 'set null'],
        ]);

        $this->assertColumns('evaluation_questionnaires', [
            'id' => ['bigint unsigned', false, null, true],
            'evaluation_id' => ['bigint unsigned', false, null, false],
            'evaluation_template_id' => ['bigint unsigned', false, null, false],
            'title_snapshot' => ['varchar(160)', false, null, false],
            'type' => ['varchar(20)', false, null, false],
            'position' => ['tinyint unsigned', false, null, false],
            'average_score' => ['decimal(4,2)', true, null, false],
        ]);
        $this->assertIndexes('evaluation_questionnaires', [
            'id' => [true, true],
            'evaluation_id,evaluation_template_id' => [true, false],
            'evaluation_template_id' => [false, false],
        ]);
        $this->assertForeignKeys('evaluation_questionnaires', [
            'evaluation_id' => ['evaluations', 'cascade'],
            'evaluation_template_id' => ['evaluation_templates', 'restrict'],
        ]);
    }

    public function test_evaluation_tables_and_their_referenced_tables_use_innodb(): void
    {
        $engines = array_column(Schema::getTables(DB::connection()->getDatabaseName()), 'engine', 'name');

        foreach ([
            'users',
            'departments',
            'job_titles',
            'employees',
            'evaluation_templates',
            'template_questions',
            'evaluation_cycles',
            'evaluation_configuration',
            'evaluations',
            'evaluation_questionnaires',
            'evaluation_answers',
        ] as $table) {
            $this->assertSame('InnoDB', $engines[$table] ?? null, $table);
        }
    }

    public function test_evaluation_tables_are_created_empty(): void
    {
        $this->assertDatabaseEmpty('evaluation_cycles');
        $this->assertDatabaseEmpty('evaluations');
        $this->assertDatabaseEmpty('evaluation_questionnaires');
        $this->assertDatabaseEmpty('evaluation_answers');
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
