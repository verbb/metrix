<?php
namespace verbb\metrix\migrations;

use craft\db\Migration;

class m261209_000001_source_cache_column extends Migration
{
    // Public Methods
    // =========================================================================

    public function safeUp(): bool
    {
        // Provider option lists (zones, sites, properties) are cached here as one JSON value, and a large account's list
        // can pass the 64 KB of a MySQL or MariaDB TEXT column. PostgreSQL keeps its unlimited `text` type.
        $this->alterColumn('{{%metrix_sources}}', 'cache', $this->longText());

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261209_000001_source_cache_column cannot be reverted.\n";

        return false;
    }
}
