<?php

namespace ErnestDefoe\Moments\Tests\integration\migrations;

use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * A fresh install carries only the index names Laravel generates (table
 * prefix included), never the hand-picked names 1.0.x used.
 */
class IndexNamesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('ernestdefoe-moments');
    }

    #[Test]
    public function fresh_install_has_only_generated_index_names(): void
    {
        $this->app();
        $db = $this->database();
        $schema = $db->getSchemaBuilder();
        $prefix = $db->getTablePrefix();

        foreach (IndexFixtures::expected($db->getDriverName()) as $table => $indexes) {
            $names = $schema->getIndexListing($table);

            foreach ($indexes as $index) {
                $this->assertContains($prefix.$index, $names, "$table is missing $prefix$index");
            }

            foreach (IndexFixtures::OLD_NAMES[$table] ?? [] as $old) {
                $this->assertNotContains($old, $names, "$table still has the hand-named $old");
            }
        }
    }
}
