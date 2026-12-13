<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

/*
 * 1.0.x named its indexes by hand. Laravel doesn't prefix a name it is given,
 * so two forums sharing one database with different table prefixes collided
 * (PostgreSQL and SQLite index names are schema-wide). The table migrations
 * now let Laravel generate prefixed names; this moves an existing install's
 * indexes over to them.
 *
 * Each index is created under its generated name before the old one is
 * dropped, so a foreign key on MySQL always has an index to lean on. An
 * install that never had the old names (a fresh one) is left as it is.
 */
return [
    'up' => function (Builder $schema) {
        $connection = $schema->getConnection();
        $fullText = in_array($connection->getDriverName(), ['mysql', 'mariadb'], true);
        $prefix = $connection->getConfig('prefix_indexes') ? $connection->getTablePrefix() : '';

        // [table, 1.0.x name, type, columns]
        $indexes = [
            ['moments_entries', 'moments_entries_parent_idx', 'index', ['parent_id', 'id']],
            ['moments_entries', 'moments_entries_privacy_idx', 'index', ['privacy', 'parent_id', 'id']],
            ['moments_entries', 'moments_entries_user_idx', 'index', ['user_id', 'parent_id', 'id']],
            ['moments_entries', 'moments_entries_audience_idx', 'index', ['audience_user_id', 'privacy']],
            ['moments_entries', 'moments_entries_root_idx', 'index', ['root_id', 'id']],
            ['moments_entries', 'moments_entries_thread_idx', 'index', ['thread_id', 'id']],
            ['moments_entries', 'moments_entries_repost_idx', 'index', ['repost_of_id', 'user_id']],
            ['moments_entries', 'moments_entries_created_idx', 'index', ['created_at']],
            ['moments_entries', 'moments_entries_hidden_idx', 'index', ['hidden_at']],
            ['moments_entries', 'moments_entries_search_fulltext', 'fulltext', ['search_text']],
            ['moments_media', 'moments_media_entry_idx', 'index', ['entry_id', 'position']],
            ['moments_media', 'moments_media_user_idx', 'index', ['user_id', 'created_at']],
            ['moments_reactions', 'moments_reactions_user_idx', 'index', ['user_id', 'entry_id']],
            ['moments_bookmarks', 'moments_bookmarks_entry_idx', 'index', ['entry_id']],
            ['moments_topics', 'moments_topics_key_unique', 'unique', ['name_key']],
            ['moments_topics', 'moments_topics_popular_idx', 'index', ['moment_count', 'last_used_at']],
            ['moments_topics', 'moments_topics_active_idx', 'index', ['last_used_at']],
            ['moments_entry_topic', 'moments_entry_topic_feed_idx', 'index', ['topic_id', 'entry_id']],
            ['moments_reports', 'moments_reports_once', 'unique', ['entry_id', 'user_id']],
            ['moments_reports', 'moments_reports_created_idx', 'index', ['created_at']],
        ];

        foreach ($indexes as [$table, $old, $type, $columns]) {
            if (($type === 'fulltext' && ! $fullText) || ! $schema->hasTable($table)) {
                continue;
            }

            $names = $schema->getIndexListing($table);
            if (! in_array($old, $names, true)) {
                continue;
            }

            // The name Blueprint::createIndexName() gives it.
            $generated = str_replace(['-', '.'], '_', strtolower($prefix.$table.'_'.implode('_', $columns).'_'.$type));

            $schema->table($table, function (Blueprint $blueprint) use ($old, $type, $columns, $generated, $names) {
                if (! in_array($generated, $names, true)) {
                    $blueprint->{$type}($columns);
                }

                match ($type) {
                    'unique' => $blueprint->dropUnique($old),
                    'fulltext' => $blueprint->dropFullText($old),
                    default => $blueprint->dropIndex($old),
                };
            });
        }
    },
    'down' => function (Builder $schema) {
        // Nothing to undo: the table migrations' own down() drops the generated names.
    },
];
