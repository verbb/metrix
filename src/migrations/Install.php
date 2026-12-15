<?php
namespace verbb\metrix\migrations;

use verbb\metrix\Metrix;
use verbb\metrix\models\View;
use verbb\metrix\services\Widgets;

use Craft;
use craft\db\Migration;
use craft\db\Table;
use craft\events\PluginEvent;
use craft\services\Plugins;

use verbb\auth\Auth;

class Install extends Migration
{
    // Public Methods
    // =========================================================================

    public function safeUp(): bool
    {
        // Ensure that the Auth module kicks off setting up tables
        Auth::getInstance()->migrator->up();

        $this->createTables();
        $this->createIndexes();
        $this->createForeignKeys();
        $this->createDefaultData();

        return true;
    }

    public function safeDown(): bool
    {
        // Delete all tokens for this plugin first, because our after-delete-token listener reads `metrix_sources`.
        Auth::getInstance()->getTokens()->deleteTokensByOwner('metrix');

        $this->dropProjectConfig();
        $this->dropForeignKeys();
        $this->dropTables();

        // The sequence lives in Craft's own table, so it would outlast the plugin and hide the setup checklist after
        // a reinstall.
        $this->delete(Table::SEQUENCES, ['name' => Widgets::WIDGETS_ADDED_SEQUENCE]);

        return true;
    }

    public function createTables(): void
    {
        $this->archiveTableIfExists('{{%metrix_presets}}');
        $this->createTable('{{%metrix_presets}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string()->notNull(),
            'handle' => $this->string(64)->notNull(),
            'enabled' => $this->string()->notNull()->defaultValue('true'),
            'widgets' => $this->text(),
            'sortOrder' => $this->smallInteger()->unsigned(),
            'dateDeleted' => $this->dateTime(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);

        $this->archiveTableIfExists('{{%metrix_sources}}');
        $this->createTable('{{%metrix_sources}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string()->notNull(),
            'handle' => $this->string()->notNull(),
            'enabled' => $this->boolean(),
            'type' => $this->string()->notNull(),
            'settings' => $this->text(),
            'sortOrder' => $this->smallInteger()->unsigned(),
            'cache' => $this->longText(),
            'dateLastFetch' => $this->dateTime(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);

        $this->archiveTableIfExists('{{%metrix_views}}');
        $this->createTable('{{%metrix_views}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string()->notNull(),
            'handle' => $this->string()->notNull(),
            'settings' => $this->text(),
            'sortOrder' => $this->smallInteger()->unsigned(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);

        $this->archiveTableIfExists('{{%metrix_widgets}}');
        $this->createTable('{{%metrix_widgets}}', [
            'id' => $this->primaryKey(),
            'sourceId' => $this->integer()->notNull(),
            'viewId' => $this->integer()->notNull(),
            'type' => $this->string()->notNull(),
            'settings' => $this->text(),
            'sortOrder' => $this->smallInteger()->unsigned(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);
    }

    public function createIndexes(): void
    {
        // Project config can pass a preset's name or handle to another preset in one apply, so the preset model checks
        // uniqueness instead, as Craft does for sections and sites.
        $this->createIndex(null, '{{%metrix_presets}}', ['name'], false);
        $this->createIndex(null, '{{%metrix_presets}}', ['handle'], false);

        $this->createIndex(null, '{{%metrix_sources}}', ['name'], true);
        $this->createIndex(null, '{{%metrix_sources}}', ['handle'], true);

        $this->createIndex(null, '{{%metrix_views}}', ['name'], true);
        $this->createIndex(null, '{{%metrix_views}}', ['handle'], true);

        $this->createIndex(null, '{{%metrix_widgets}}', ['sourceId'], false);
        $this->createIndex(null, '{{%metrix_widgets}}', ['viewId'], false);
    }

    public function createForeignKeys(): void
    {
        $this->addForeignKey(null, '{{%metrix_widgets}}', ['sourceId'], '{{%metrix_sources}}', ['id'], 'CASCADE', null);
        $this->addForeignKey(null, '{{%metrix_widgets}}', ['viewId'], '{{%metrix_views}}', ['id'], 'CASCADE', null);
    }

    public function dropTables(): void
    {
        $this->dropTableIfExists('{{%metrix_presets}}');
        $this->dropTableIfExists('{{%metrix_sources}}');
        $this->dropTableIfExists('{{%metrix_views}}');
        $this->dropTableIfExists('{{%metrix_widgets}}');
    }

    public function dropForeignKeys(): void
    {
        if ($this->db->tableExists('{{%metrix_widgets}}')) {
            $this->dropForeignKeyIfExists('{{%metrix_widgets}}', 'sourceId');
            $this->dropForeignKeyIfExists('{{%metrix_widgets}}', 'viewId');
        }
    }

    public function dropProjectConfig(): void
    {
        Craft::$app->getProjectConfig()->remove('metrix');
    }

    public function createDefaultData(): void
    {
        $view = new View([
            'name' => 'Default',
            'handle' => 'default',
        ]);

        Metrix::$plugin->getViews()->saveView($view);

        // When another environment's project config installs the plugin, its presets are the full set, even if there
        // are none. Presets created here wouldn't reach project config while Craft applies incoming changes, so they'd
        // only exist in this database.
        if (Craft::$app->getProjectConfig()->get('plugins.metrix', true) !== null) {
            Metrix::$plugin->getPresets()->ensurePresetsInDatabase();
        } else {
            $this->_createDefaultPresets();
        }
    }


    // Private Methods
    // =========================================================================

    private function _createDefaultPresets(): void
    {
        $pluginsService = Craft::$app->getPlugins();

        // Outside a plugin install the widget types already load, so the presets can be created straight away.
        if ($pluginsService->isPluginEnabled('metrix')) {
            Metrix::$plugin->getPresets()->ensureDefaultPresets();

            return;
        }

        // Craft only registers the plugin after this migration has run, and until then it can't load Metrix's widget
        // types. Presets built now would be written to project config as missing widgets, so wait for the install to
        // finish. Craft still allows project config changes at that point, even when admin changes are disallowed.
        $handler = function(PluginEvent $event) use (&$handler, $pluginsService): void {
            if ($event->plugin->getHandle() !== 'metrix') {
                return;
            }

            $pluginsService->off(Plugins::EVENT_AFTER_INSTALL_PLUGIN, $handler);

            Metrix::$plugin->getPresets()->ensureDefaultPresets();
        };

        $pluginsService->on(Plugins::EVENT_AFTER_INSTALL_PLUGIN, $handler);
    }
}
