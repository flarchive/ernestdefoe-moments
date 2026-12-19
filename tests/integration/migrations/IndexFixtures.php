<?php

namespace ErnestDefoe\Moments\Tests\integration\migrations;

use Flarum\Testing\integration\TestCase as FlarumTestCase;
use Illuminate\Container\Container;
use Illuminate\Database\Connection;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\Schema\Builder;
use ReflectionClass;

/** The index names Moments' migrations create, and the ones 1.0.x used. */
final class IndexFixtures
{
    /** Index names 1.0.x gave by hand, per table. */
    public const OLD_NAMES = [
        'moments_entries' => [
            'moments_entries_parent_idx', 'moments_entries_privacy_idx', 'moments_entries_user_idx',
            'moments_entries_audience_idx', 'moments_entries_root_idx', 'moments_entries_thread_idx',
            'moments_entries_repost_idx', 'moments_entries_created_idx', 'moments_entries_hidden_idx',
            'moments_entries_search_fulltext',
        ],
        'moments_media' => ['moments_media_entry_idx', 'moments_media_user_idx'],
        'moments_reactions' => ['moments_reactions_user_idx'],
        'moments_bookmarks' => ['moments_bookmarks_entry_idx'],
        'moments_topics' => ['moments_topics_key_unique', 'moments_topics_popular_idx', 'moments_topics_active_idx'],
        'moments_entry_topic' => ['moments_entry_topic_feed_idx'],
        'moments_reports' => ['moments_reports_once', 'moments_reports_created_idx'],
    ];

    /** Tables in an order that can be dropped one by one. */
    public const TABLES = [
        'moments_entry_topic', 'moments_topics', 'moments_reports', 'moments_bookmarks',
        'moments_reactions', 'moments_media', 'moments_entries', 'users',
    ];

    /**
     * Generated names, without the table prefix.
     *
     * @return array<string, list<string>>
     */
    public static function expected(string $driver): array
    {
        $entries = [
            'moments_entries_parent_id_id_index', 'moments_entries_privacy_parent_id_id_index',
            'moments_entries_user_id_parent_id_id_index', 'moments_entries_audience_user_id_privacy_index',
            'moments_entries_root_id_id_index', 'moments_entries_thread_id_id_index',
            'moments_entries_repost_of_id_user_id_index', 'moments_entries_created_at_index',
            'moments_entries_hidden_at_index',
        ];
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $entries[] = 'moments_entries_search_text_fulltext';
        }

        return [
            'moments_entries' => $entries,
            'moments_media' => ['moments_media_entry_id_position_index', 'moments_media_user_id_created_at_index'],
            'moments_reactions' => ['moments_reactions_user_id_entry_id_index'],
            'moments_bookmarks' => ['moments_bookmarks_entry_id_index'],
            'moments_topics' => [
                'moments_topics_name_key_unique', 'moments_topics_moment_count_last_used_at_index',
                'moments_topics_last_used_at_index',
            ],
            'moments_entry_topic' => ['moments_entry_topic_topic_id_entry_id_index'],
            'moments_reports' => ['moments_reports_entry_id_user_id_unique', 'moments_reports_created_at_index'],
        ];
    }

    /**
     * A connection to the test database whose table prefix is the configured
     * one plus `$extra`, so a test can build a whole install of its own
     * beside the suite's tables, outside the suite's transaction.
     */
    public static function connection(string $extra): Connection
    {
        // The same place flarum/testing keeps its install (UsesTmpDir): CI points it elsewhere.
        $tmp = getenv('FLARUM_TEST_TMP_DIR_LOCAL') ?: getenv('FLARUM_TEST_TMP_DIR') ?: dirname((string) (new ReflectionClass(FlarumTestCase::class))->getFileName()).'/tmp';
        $config = (require $tmp.'/config.php')['database'];

        if ($config['driver'] === 'sqlite' && ! file_exists($config['database'])) {
            $config['database'] = $tmp.'/'.$config['database'];
        }
        if (in_array($config['driver'], ['mysql', 'mariadb'], true)) {
            $config['engine'] = 'InnoDB';
        }
        $config['prefix'] = ($config['prefix'] ?? '').$extra;
        $config['prefix_indexes'] = true;

        return (new ConnectionFactory(new Container()))->make($config, 'moments_'.$extra);
    }

    /** Runs Moments' schema migrations from `$dir` (permissions need the full forum and are skipped). */
    public static function migrate(Connection $db, string $dir): void
    {
        $files = glob($dir.'/*.php') ?: [];
        sort($files);

        foreach ($files as $file) {
            if (! str_contains($file, 'add_default_permissions')) {
                $migration = require $file;
                $migration['up']($db->getSchemaBuilder());
            }
        }
    }

    public static function currentMigrations(): string
    {
        return __DIR__.'/../../../migrations';
    }

    public static function migrations101(): string
    {
        return __DIR__.'/../fixtures/migrations-1.0.1';
    }

    /** The parts of `users` Moments' foreign keys point at. */
    public static function createUsers(Builder $schema): void
    {
        $schema->create('users', function ($table) {
            $table->increments('id');
            $table->string('username', 100);
        });
    }

    public static function dropAll(Connection $db): void
    {
        $schema = $db->getSchemaBuilder();
        $schema->disableForeignKeyConstraints();
        foreach (self::TABLES as $table) {
            $schema->dropIfExists($table);
        }
        $schema->enableForeignKeyConstraints();
    }
}
