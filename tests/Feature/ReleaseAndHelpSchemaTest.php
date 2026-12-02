<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReleaseAndHelpSchemaTest extends TestCase
{
    public function test_releases_have_unique_versions_and_keep_the_release_when_its_author_is_deleted(): void
    {
        $this->assertColumns('system_releases', [
            'id' => ['bigint unsigned', false, null, true],
            'version' => ['varchar(30)', false, null, false],
            'title' => ['text', false, null, false],
            'summary' => ['text', false, null, false],
            'source_notes' => ['longtext', true, null, false],
            'changes' => ['json', false, null, false],
            'github_tag_url' => ['varchar(255)', true, null, false],
            'is_published' => ['tinyint(1)', false, '0', false],
            'published_at' => ['timestamp', true, null, false],
            'created_by' => ['bigint unsigned', true, null, false],
            'created_at' => ['timestamp', true, null, false],
            'updated_at' => ['timestamp', true, null, false],
        ]);

        $this->assertIndexes('system_releases', [
            'id' => [true, true],
            'version' => [true, false],
            'is_published' => [false, false],
            'published_at' => [false, false],
            'created_by' => [false, false],
        ]);

        $this->assertForeignKeys('system_releases', [
            'created_by' => ['users', 'set null'],
        ]);
    }

    public function test_release_reads_require_read_at_and_cascade_on_user_or_release_deletion(): void
    {
        $this->assertColumns('user_release_reads', [
            'id' => ['bigint unsigned', false, null, true],
            'user_id' => ['bigint unsigned', false, null, false],
            'system_release_id' => ['bigint unsigned', false, null, false],
            'read_at' => ['timestamp', false, null, false],
        ]);

        $this->assertForeignKeys('user_release_reads', [
            'user_id' => ['users', 'cascade'],
            'system_release_id' => ['system_releases', 'cascade'],
        ]);
    }

    public function test_release_reads_enforce_one_read_per_user_and_release(): void
    {
        $this->assertIndexes('user_release_reads', [
            'id' => [true, true],
            'user_id,system_release_id' => [true, false],
            'system_release_id' => [false, false],
        ]);

        $indexColumns = array_column(Schema::getIndexes('user_release_reads'), 'columns', 'name');
        $this->assertSame(['user_id', 'system_release_id'], $indexColumns['uq_user_release'] ?? null);
    }

    public function test_help_articles_have_unique_slugs_and_keep_the_article_when_its_author_is_deleted(): void
    {
        $this->assertColumns('help_articles', [
            'id' => ['bigint unsigned', false, null, true],
            'title' => ['varchar(160)', false, null, false],
            'slug' => ['varchar(180)', false, null, false],
            'category' => ['varchar(80)', false, null, false],
            'target_role' => ['varchar(20)', false, 'all', false],
            'content' => ['longtext', false, null, false],
            'sort_order' => ['smallint unsigned', false, '1', false],
            'is_published' => ['tinyint(1)', false, '1', false],
            'created_by' => ['bigint unsigned', true, null, false],
            'created_at' => ['timestamp', true, null, false],
            'updated_at' => ['timestamp', true, null, false],
        ]);

        $this->assertIndexes('help_articles', [
            'id' => [true, true],
            'slug' => [true, false],
            'category' => [false, false],
            'target_role' => [false, false],
            'is_published' => [false, false],
            'created_by' => [false, false],
        ]);

        $this->assertForeignKeys('help_articles', [
            'created_by' => ['users', 'set null'],
        ]);
    }

    public function test_release_and_help_tables_and_their_referenced_tables_use_innodb(): void
    {
        $engines = array_column(Schema::getTables(DB::connection()->getDatabaseName()), 'engine', 'name');

        foreach (['users', 'system_releases', 'user_release_reads', 'help_articles'] as $table) {
            $this->assertSame('InnoDB', $engines[$table] ?? null, $table);
        }
    }

    public function test_release_and_help_tables_are_created_empty(): void
    {
        $this->assertDatabaseEmpty('system_releases');
        $this->assertDatabaseEmpty('user_release_reads');
        $this->assertDatabaseEmpty('help_articles');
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
