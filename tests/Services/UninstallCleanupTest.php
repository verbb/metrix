<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\helpers\DashboardSetup;
use verbb\metrix\migrations\Install;
use verbb\metrix\services\Widgets;

use craft\db\Table;
use craft\helpers\Sequence;
use craft\services\Plugins;

beforeEach(function() {
    $this->uninstallInstallDate = Craft::$app->getPlugins()->getStoredPluginInfo('metrix')['installDate'] ?? null;
    $this->uninstallTransaction = Craft::$app->getDb()->beginTransaction();
    $this->uninstallWidgets = Metrix::$plugin->get('widgets');

    Craft::$app->getDb()->createCommand()->delete('{{%metrix_widgets}}')->execute();
    Craft::$app->getDb()->createCommand()->delete(Table::SEQUENCES, ['name' => Widgets::WIDGETS_ADDED_SEQUENCE])->execute();
    Metrix::$plugin->set('widgets', new Widgets());
});

afterEach(function() {
    $this->uninstallTransaction->rollBack();
    uninstallCleanupInstallDate($this->uninstallInstallDate);
    Metrix::$plugin->set('widgets', $this->uninstallWidgets);
});

// Craft keeps each plugin's stored info in memory, so this changes the install date the setup check reads without
// writing to the plugins table.
function uninstallCleanupInstallDate(?DateTime $date): void
{
    $plugins = Craft::$app->getPlugins();
    $plugins->getStoredPluginInfo('metrix');

    $property = new ReflectionProperty(Plugins::class, '_storedPluginInfo');
    $info = $property->getValue($plugins);

    $info['metrix']['installDate'] = $date;

    $property->setValue($plugins, $info);
}

it('removes the widgets added marker on uninstall so a reinstall shows the setup checklist', function() {
    // Two widgets have been added on this install, so the checklist is gone for good.
    Sequence::next(Widgets::WIDGETS_ADDED_SEQUENCE);
    Sequence::next(Widgets::WIDGETS_ADDED_SEQUENCE);

    // Run the uninstall's clean-up without dropping the tables and project config the rest of the suite needs.
    $migration = new class() extends Install {
        public function dropProjectConfig(): void
        {
        }

        public function dropForeignKeys(): void
        {
        }

        public function dropTables(): void
        {
        }
    };
    $migration->compact = true;

    expect($migration->safeDown())->toBeTrue()
        ->and(Sequence::current(Widgets::WIDGETS_ADDED_SEQUENCE))->toBe(0);

    // A reinstall gets a new install date and starts with no widgets.
    uninstallCleanupInstallDate(new DateTime('now', new DateTimeZone('UTC')));
    Metrix::$plugin->set('widgets', new Widgets());

    expect(DashboardSetup::getSteps())->toBeArray();
});
