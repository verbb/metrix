<?php
namespace verbb\metrix\migrations;

use verbb\metrix\Metrix;

use craft\db\Migration;

class m261225_000000_restore_misplaced_presets extends Migration
{
    // Public Methods
    // =========================================================================

    public function safeUp(): bool
    {
        Metrix::$plugin->getPresets()->restoreMisplacedPresets();

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261225_000000_restore_misplaced_presets cannot be reverted.\n";

        return false;
    }
}
