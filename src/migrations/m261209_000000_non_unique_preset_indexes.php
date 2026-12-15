<?php
namespace verbb\metrix\migrations;

use craft\db\Migration;

class m261209_000000_non_unique_preset_indexes extends Migration
{
    // Public Methods
    // =========================================================================

    public function safeUp(): bool
    {
        // Project config can pass a preset's name or handle to another preset in one apply. Unique indexes made that
        // fail when the preset taking the name was saved first, so the preset model checks uniqueness instead.
        $this->dropIndexIfExists('{{%metrix_presets}}', ['name'], true);
        $this->dropIndexIfExists('{{%metrix_presets}}', ['handle'], true);

        $this->createIndexIfMissing('{{%metrix_presets}}', ['name'], false);
        $this->createIndexIfMissing('{{%metrix_presets}}', ['handle'], false);

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261209_000000_non_unique_preset_indexes cannot be reverted.\n";

        return false;
    }
}
