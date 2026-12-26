<?php
namespace verbb\metrix\helpers;

use verbb\metrix\base\Widget;
use verbb\metrix\base\WidgetInterface;

use Craft;
use craft\helpers\Json;

/**
 * Prepares widgets for the dashboard page.
 *
 * @internal
 */
class DashboardWidget
{
    // Static Methods
    // =========================================================================

    /**
     * Returns the widget's front-end data with its settings key. The key isn't part of `getFrontEndData()`, as presets are
     * saved from that, and custom widgets can replace it.
     */
    public static function getData(WidgetInterface $widget): array
    {
        $data = $widget->getFrontEndData();

        if ($widget instanceof Widget) {
            $data['settingsKey'] = self::getSettingsKey($widget);
        }

        return $data;
    }

    /**
     * Identifies the settings a widget's figures and title come from, so an open dashboard can tell that someone has edited
     * the widget since the page loaded. The width is left out, as it only affects the layout. The key is signed because
     * custom widgets can have settings that aren't in their front-end data.
     */
    public static function getSettingsKey(Widget $widget): string
    {
        $settings = $widget->getSettings();
        unset($settings['width']);

        $value = Json::encode([$widget::class, $widget->sourceId, $widget->getResolvedPeriod(), $settings]);

        // Use a key that Craft doesn't accept for its own signed request params.
        $key = hash('sha256', "metrix-widget\0" . Craft::$app->getConfig()->getGeneral()->securityKey);

        return substr(hash_hmac('sha256', $value, $key), 0, 16);
    }
}
