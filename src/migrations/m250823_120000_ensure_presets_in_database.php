<?php
namespace verbb\metrix\migrations;

use verbb\metrix\Metrix;

use craft\db\Migration;

class m250823_120000_ensure_presets_in_database extends Migration
{
    public function safeUp(): bool
    {
        // Presets an old rebuild misplaced have to come back first, or the default ones would be created in their place.
        Metrix::$plugin->getPresets()->restoreMisplacedPresets();
        Metrix::$plugin->getPresets()->ensureDefaultPresets();

        return true;
    }

    public function safeDown(): bool
    {
        return true;
    }
}
