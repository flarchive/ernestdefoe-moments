<?php

namespace ErnestDefoe\Moments\Tests\integration\migrations;

use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * 1.0.x named its indexes by hand, so two forums sharing one database with
 * different table prefixes collided. Each test builds installs of its own
 * under an extra table prefix, beside the suite's tables, and removes them.
 */
class IndexUpgradeTest extends TestCase
{
    /** @var list<Connection> */
    private array $connections = [];

    protected function tearDown(): void
    {
        foreach ($this->connections as $db) {
            IndexFixtures::dropAll($db);
            $db->disconnect();
        }

        parent::tearDown();
    }

    private function install(string $extra): Connection
    {
        $db = IndexFixtures::connection($extra);
        IndexFixtures::dropAll($db);
        IndexFixtures::createUsers($db->getSchemaBuilder());
        $this->connections[] = $db;

        return $db;
    }

    private function assertGeneratedNames(Connection $db): void
    {
        $schema = $db->getSchemaBuilder();
        $prefix = $db->getTablePrefix();

        foreach (IndexFixtures::expected($db->getDriverName()) as $table => $indexes) {
            $names = $schema->getIndexListing($table);

            foreach ($indexes as $index) {
                $this->assertContains($prefix.$index, $names, "$prefix$table is missing $prefix$index");
            }
            foreach (IndexFixtures::OLD_NAMES[$table] as $old) {
                $this->assertNotContains($old, $names, "$prefix$table still has $old");
            }
        }
    }

    /** @return array<string, list<array<string, mixed>>> */
    private function snapshot(Connection $db): array
    {
        $rows = [];
        foreach (IndexFixtures::TABLES as $table) {
            $rows[$table] = array_map(fn ($row) => (array) $row, $db->table($table)->get()->sortBy(fn ($row) => json_encode($row))->values()->all());
        }

        return $rows;
    }

    private function runUpgrade(Connection $db): void
    {
        $migration = require IndexFixtures::currentMigrations().'/2026_12_13_000000_rename_hand_named_indexes.php';
        $migration['up']($db->getSchemaBuilder());
    }

    #[Test]
    public function upgrade_from_101_renames_every_index_and_keeps_the_data(): void
    {
        $db = $this->install('mu_');
        IndexFixtures::migrate($db, IndexFixtures::migrations101());

        // The 1.0.1 schema really is the hand-named one.
        $this->assertContains('moments_entries_parent_idx', $db->getSchemaBuilder()->getIndexListing('moments_entries'));
        $this->assertContains('moments_reports_once', $db->getSchemaBuilder()->getIndexListing('moments_reports'));

        $db->table('users')->insert([['id' => 1, 'username' => 'a'], ['id' => 2, 'username' => 'b']]);
        $db->table('moments_entries')->insert([
            ['id' => 1, 'user_id' => 1, 'audience_user_id' => 1, 'root_id' => null, 'parent_id' => null, 'thread_id' => null, 'depth' => 0, 'content' => '<t>hello #walk</t>', 'search_text' => 'hello walking', 'privacy' => 'public', 'created_at' => '2026-12-01 10:00:00'],
            ['id' => 2, 'user_id' => 2, 'audience_user_id' => 1, 'root_id' => 1, 'parent_id' => 1, 'thread_id' => 2, 'depth' => 1, 'content' => '<t>reply</t>', 'search_text' => 'reply', 'privacy' => 'public', 'created_at' => '2026-12-01 10:01:00'],
        ]);
        $db->table('moments_media')->insert(['entry_id' => 1, 'user_id' => 1, 'kind' => 'image', 'source' => 'local', 'url' => 'http://localhost/a.webp', 'position' => 0]);
        $db->table('moments_reactions')->insert(['entry_id' => 1, 'user_id' => 2, 'reaction' => 'heart']);
        $db->table('moments_bookmarks')->insert(['entry_id' => 1, 'user_id' => 2]);
        $db->table('moments_topics')->insert(['id' => 1, 'name' => 'walk', 'name_key' => 'walk', 'moment_count' => 1]);
        $db->table('moments_entry_topic')->insert(['entry_id' => 1, 'topic_id' => 1]);
        $db->table('moments_reports')->insert(['entry_id' => 1, 'user_id' => 2, 'reason' => 'spam']);

        $before = $this->snapshot($db);

        $this->runUpgrade($db);

        $this->assertGeneratedNames($db);
        $this->assertSame($before, $this->snapshot($db));

        // The unique indexes still hold under their new names.
        $this->assertDuplicateRefused(fn () => $db->table('moments_reports')->insert(['entry_id' => 1, 'user_id' => 2, 'reason' => 'spam']));
        $this->assertDuplicateRefused(fn () => $db->table('moments_topics')->insert(['id' => 2, 'name' => 'Walk', 'name_key' => 'walk']));

        // MySQL search still has its FULLTEXT index (MATCH fails without one).
        if (in_array($db->getDriverName(), ['mysql', 'mariadb'], true)) {
            $column = $db->getQueryGrammar()->wrap('search_text');
            $ids = $db->table('moments_entries')->whereRaw("MATCH($column) AGAINST (? IN BOOLEAN MODE)", ['+walk*'])->pluck('id')->all();
            $this->assertSame([1], array_map('intval', $ids));
        }

        // Running it again changes nothing.
        $indexes = $this->indexes($db);
        $this->runUpgrade($db);
        $this->assertSame($indexes, $this->indexes($db));
    }

    #[Test]
    public function upgrade_does_nothing_on_a_fresh_install(): void
    {
        $db = $this->install('mf_');
        IndexFixtures::migrate($db, IndexFixtures::currentMigrations());
        $this->assertGeneratedNames($db);

        $indexes = $this->indexes($db);
        $this->runUpgrade($db);
        $this->assertSame($indexes, $this->indexes($db));
    }

    #[Test]
    public function two_installs_share_one_database(): void
    {
        $first = $this->install('m1_');
        $second = $this->install('m2_');

        IndexFixtures::migrate($first, IndexFixtures::currentMigrations());
        IndexFixtures::migrate($second, IndexFixtures::currentMigrations());

        $this->assertGeneratedNames($first);
        $this->assertGeneratedNames($second);

        $firstNames = array_merge(...array_values($this->indexes($first, false)));
        $secondNames = array_merge(...array_values($this->indexes($second, false)));
        $this->assertSame([], array_values(array_intersect($firstNames, $secondNames)), 'The two installs share an index name');

        // Both work: a moment in each, with the same ids.
        foreach ([$first, $second] as $db) {
            $db->table('users')->insert(['id' => 1, 'username' => 'a']);
            $db->table('moments_entries')->insert(['id' => 1, 'user_id' => 1, 'audience_user_id' => 1, 'privacy' => 'public']);
            $this->assertSame(1, $db->table('moments_entries')->count());
        }
    }

    #[Test]
    public function the_101_names_collided_where_index_names_are_schema_wide(): void
    {
        $first = $this->install('o1_');
        $second = $this->install('o2_');
        IndexFixtures::migrate($first, IndexFixtures::migrations101());

        if (! in_array($first->getDriverName(), ['pgsql', 'sqlite'], true)) {
            // MySQL and MariaDB name indexes per table; their foreign key names were always generated.
            IndexFixtures::migrate($second, IndexFixtures::migrations101());
            $this->assertTrue($second->getSchemaBuilder()->hasTable('moments_reports'));

            return;
        }

        $this->expectException(QueryException::class);
        IndexFixtures::migrate($second, IndexFixtures::migrations101());
    }

    /**
     * Index names per table; SQLite calls every primary key just "primary".
     *
     * @return array<string, list<string>>
     */
    private function indexes(Connection $db, bool $withPrimary = true): array
    {
        $indexes = [];
        foreach (array_keys(IndexFixtures::OLD_NAMES) as $table) {
            $names = array_column(array_filter($db->getSchemaBuilder()->getIndexes($table), fn ($index) => $withPrimary || ! $index['primary']), 'name');
            sort($names);
            $indexes[$table] = $names;
        }

        return $indexes;
    }

    private function assertDuplicateRefused(callable $insert): void
    {
        try {
            $insert();
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('A duplicate row was accepted');
    }
}
