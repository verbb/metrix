<?php

declare(strict_types=1);

use craft\base\MemoizableArray;
use craft\events\RegisterComponentTypesEvent;
use craft\helpers\FileHelper;
use craft\helpers\ProjectConfig as ProjectConfigHelper;
use craft\services\Plugins;
use craft\services\ProjectConfig;
use craft\web\View as CraftView;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use verbb\metrix\Metrix;
use verbb\metrix\controllers\SettingsController;
use verbb\metrix\models\Settings;
use verbb\metrix\periods\Last30Days;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\periods\Today;
use verbb\metrix\services\Periods;
use verbb\metrix\services\Widgets;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\Realtime;
use verbb\metrix\widgets\Table;
use yii\base\Event;

// Saving Settings → Widgets while a custom widget type or period isn't registered must keep it in the stored settings, so
// it works again once it's back. These render the real page, post back what a browser would submit, and read what would
// be stored. Project config is held in memory, so nothing is written.

class UnavailableHeatmap extends Line
{
    public static function displayName(): string
    {
        return 'Heatmap';
    }
}

class UnavailableQuarter extends Last30Days
{
    public static function displayName(): string
    {
        return 'This Quarter';
    }
}

function registerUnavailableHeatmap(RegisterComponentTypesEvent $event): void
{
    $event->types[] = UnavailableHeatmap::class;
}

function registerUnavailableQuarter(RegisterComponentTypesEvent $event): void
{
    $event->types[] = UnavailableQuarter::class;
}

/** Registers or stops registering the custom classes, as turning their module on or off does. */
function toggleUnavailableTypes(bool $on): void
{
    Event::off(Widgets::class, Widgets::EVENT_REGISTER_WIDGET_TYPES, 'registerUnavailableHeatmap');
    Event::off(Periods::class, Periods::EVENT_REGISTER_PERIOD_TYPES, 'registerUnavailableQuarter');

    if ($on) {
        Event::on(Widgets::class, Widgets::EVENT_REGISTER_WIDGET_TYPES, 'registerUnavailableHeatmap');
        Event::on(Periods::class, Periods::EVENT_REGISTER_PERIOD_TYPES, 'registerUnavailableQuarter');
    }

    // The service remembers its periods for the whole request.
    Metrix::$plugin->set('periods', new Periods());
}

/** Settings saved while the module was on, with Realtime turned off so the types are a list and not "All". */
function unavailableTypeSettings(): array
{
    $enabled = [Today::class, Last7Days::class, Last30Days::class, UnavailableQuarter::class];
    $rows = (new Settings())->getPeriodSettingsRows();
    expect(array_column($rows, 'id'))->toContain(UnavailableQuarter::class);

    return [
        'pluginName' => 'Metrix',
        'enableCache' => true,
        'cacheDuration' => 'PT10M',
        'realtimeInterval' => 10,
        'defaultWidgetConfig' => ['type' => UnavailableHeatmap::class, 'inheritPeriod' => '', 'period' => UnavailableQuarter::class, 'width' => '1'],
        'enabledWidgetTypes' => [Counter::class, Line::class, Table::class, UnavailableHeatmap::class],
        'periodSettings' => array_map(
            fn(array $row) => ['id' => $row['id'], 'enabled' => in_array($row['id'], $enabled, true) ? '1' : ''],
            $rows,
        ),
    ];
}

function unavailableTypeProjectConfig(array $stored): ProjectConfig
{
    return new class($stored) extends ProjectConfig {
        private array $saved;
        private int $saves = 0;

        public function __construct(array $stored, array $config = [])
        {
            $this->saved = ProjectConfigHelper::packAssociativeArrays($stored);
            parent::__construct($config);
        }

        public function getSaved(): array
        {
            return ProjectConfigHelper::unpackAssociativeArrays($this->saved);
        }

        public function getSaves(): int
        {
            return $this->saves;
        }

        public function get(?string $path = null, bool $getFromExternalConfig = false): mixed
        {
            return $path === 'plugins.metrix.settings' ? $this->saved : parent::get($path, $getFromExternalConfig);
        }

        public function set(string $path, mixed $value, ?string $message = null, bool $updateTimestamp = true, bool $force = false): bool
        {
            if ($path !== 'plugins.metrix.settings') {
                throw new RuntimeException('Unexpected project config write to ' . $path);
            }

            $this->saved = $value;
            $this->saves++;

            return true;
        }
    };
}

/** The settings a browser would submit from the rendered Widgets page. */
function submittedWidgetsPageFields(): array
{
    CpRequestContext::activate('metrix/settings/widgets', 'GET');
    $view = Craft::$app->getView();
    $controller = Craft::$app->controller;
    // `{% requireAdmin %}` runs through the current controller.
    Craft::$app->controller = new SettingsController('settings', Metrix::$plugin);
    $templateMode = $view->getTemplateMode();
    $view->setTemplateMode(CraftView::TEMPLATE_MODE_CP);
    $twig = $view->getTwig();
    $loader = $twig->getLoader();
    // Render the settings fields without the surrounding CP layout, in the namespace Verbb Base's layout gives them.
    $twig->setLoader(new \Twig\Loader\ChainLoader([
        new \Twig\Loader\ArrayLoader(['metrix/_layouts/settings' => "{% namespace 'settings' %}{% block settingsContent %}{% endblock %}{% endnamespace %}"]),
        $loader,
    ]));

    try {
        $html = $view->renderTemplate('metrix/settings/widgets', ['settings' => Metrix::$plugin->getSettings()]);
    } finally {
        Craft::$app->controller = $controller;
        $twig->setLoader($loader);
        $view->setTemplateMode($templateMode);
    }

    $document = new DOMDocument();
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);
    $pairs = [];

    foreach ($xpath->query('//*[self::input or self::select or self::textarea][@name][not(@disabled)][not(ancestor::fieldset[@disabled])]') as $field) {
        if (in_array($field->getAttribute('type'), ['checkbox', 'radio'], true) && !$field->hasAttribute('checked')) {
            continue;
        }

        $value = match ($field->nodeName) {
            // A browser submits the first option when none is selected.
            'select' => ($xpath->query('.//option[@selected]', $field)->item(0) ?? $xpath->query('.//option', $field)->item(0))?->getAttribute('value') ?? '',
            'textarea' => $field->textContent,
            default => $field->getAttribute('value'),
        };
        $pairs[] = rawurlencode($field->getAttribute('name')) . '=' . rawurlencode($value);
    }

    parse_str(implode('&', $pairs), $body);

    return $body['settings'] ?? [];
}

/**
 * Saves the page with a new Cache Duration while the module is on or off, then turns the module back on and returns the
 * settings as they load from what was stored.
 */
function saveWidgetsPage(bool $moduleOn, ?callable $change = null, bool $allPeriodsOn = false): Settings
{
    toggleUnavailableTypes(true);
    $stored = unavailableTypeSettings();

    if ($allPeriodsOn) {
        $stored['periodSettings'] = array_map(fn(array $row) => ['enabled' => '1'] + $row, $stored['periodSettings']);
    }

    toggleUnavailableTypes($moduleOn);

    $plugins = Craft::$app->getPlugins();
    $projectConfig = unavailableTypeProjectConfig($stored);
    Craft::$app->set('projectConfig', $projectConfig);
    $property = new ReflectionProperty(Plugins::class, '_storedPluginInfo');
    $info = $property->getValue($plugins);
    $info['metrix']['settings'] = $stored;
    $property->setValue($plugins, $info);
    Metrix::$plugin->setSettings($stored);

    AdminUser::login();
    $fields = submittedWidgetsPageFields();
    expect($fields)->toHaveKeys(['cacheDuration', 'enabledWidgetTypes', 'periodSettings', 'defaultWidgetConfig']);
    $fields['cacheDuration'] = 'PT5M';
    $fields = $change ? $change($fields) : $fields;

    CpRequestContext::activate('actions/metrix/settings/save-settings');
    Craft::$app->getRequest()->setBodyParams(['settings' => $fields]);
    (new SettingsController('settings', Metrix::$plugin))->actionSaveSettings();

    expect($projectConfig->getSaves())->toBe(1, (string)json_encode(Metrix::$plugin->getSettings()->getErrors()));

    toggleUnavailableTypes(true);
    $settings = new Settings($projectConfig->getSaved());
    expect($settings->cacheDuration)->toBe('PT5M');

    return $settings;
}

function enabledPeriodClasses(Settings $settings): array
{
    return array_merge(...$settings->getEnabledPeriods());
}

beforeEach(function() {
    $plugins = Craft::$app->getPlugins();
    // Loads the stored plugin info before it's copied.
    $plugins->getStoredPluginInfo('metrix');
    $this->storedPluginInfo = new ReflectionProperty(Plugins::class, '_storedPluginInfo');
    $this->originalPluginInfo = $this->storedPluginInfo->getValue($plugins);
    $this->originalSettings = Metrix::$plugin->getSettings()->toArray();
    $this->originalProjectConfig = Craft::$app->getProjectConfig();
    $this->originalPeriods = Metrix::$plugin->getPeriods();
    $this->originalRequest = Craft::$app->getRequest();
    $this->originalResponse = Craft::$app->getResponse();
    $this->originalIdentity = Craft::$app->getUser()->getIdentity();
});

afterEach(function() {
    toggleUnavailableTypes(false);
    Metrix::$plugin->set('periods', $this->originalPeriods);
    Metrix::$plugin->getWidgets()->clearCachedWidgets();
    Craft::$app->set('projectConfig', $this->originalProjectConfig);
    $this->storedPluginInfo->setValue(Craft::$app->getPlugins(), $this->originalPluginInfo);
    Metrix::$plugin->setSettings($this->originalSettings);
    Metrix::$plugin->getSettings()->clearErrors();
    Craft::$app->getUser()->setIdentity($this->originalIdentity);
    Craft::$app->set('request', $this->originalRequest);
    Craft::$app->set('response', $this->originalResponse);
});

it('keeps an unavailable widget type enabled, so its widgets show again', function() {
    $settings = saveWidgetsPage(false);

    expect($settings->getEnabledWidgetTypes())->toContain(UnavailableHeatmap::class);

    Metrix::$plugin->setSettings(['enabledWidgetTypes' => $settings->enabledWidgetTypes]);
    $widgets = Metrix::$plugin->getWidgets();
    (new ReflectionProperty(Widgets::class, '_widgets'))->setValue($widgets, new MemoizableArray([$heatmap = new UnavailableHeatmap()]));

    expect($widgets->getAllEnabledWidgets())->toBe([$heatmap]);
});

it('names the unavailable type and period on the page', function() {
    toggleUnavailableTypes(true);
    $stored = unavailableTypeSettings();
    toggleUnavailableTypes(false);
    $settings = new Settings($stored);
    $labels = fn(array $options) => array_column($options, 'label', 'value');
    $rows = array_column($settings->getPeriodSettingsRows(true), null, 'id');

    expect($labels($settings->getEnabledWidgetTypeSettingsOptions())[UnavailableHeatmap::class])->toBe('UnavailableHeatmap (unavailable)')
        ->and($labels($settings->getDefaultWidgetTypeSettingsOptions())[UnavailableHeatmap::class])->toBe('UnavailableHeatmap (unavailable)')
        ->and($labels($settings->getDefaultWidgetPeriodSettingsOptions())[UnavailableQuarter::class])->toBe('UnavailableQuarter (unavailable)')
        ->and($rows[UnavailableQuarter::class])->toBe(['id' => UnavailableQuarter::class, 'type' => 'UnavailableQuarter (unavailable)', 'enabled' => true])
        // The dashboard only offers what's registered.
        ->and($settings->getEnabledWidgetTypes())->not->toContain(UnavailableHeatmap::class)
        ->and(enabledPeriodClasses($settings))->not->toContain(UnavailableQuarter::class);
});

it('adds nothing for values that only come from the config file', function() {
    $configService = Craft::$app->getConfig();
    $configDir = $configService->configDir;
    $tempDir = Craft::$app->getPath()->getTempPath() . '/unavailable-types-' . bin2hex(random_bytes(8));
    FileHelper::createDirectory($tempDir);
    toggleUnavailableTypes(true);
    $stored = unavailableTypeSettings();
    toggleUnavailableTypes(false);
    $config = array_intersect_key($stored, array_flip(['defaultWidgetConfig', 'enabledWidgetTypes', 'periodSettings']));
    file_put_contents($tempDir . '/metrix.php', '<?php return ' . var_export($config, true) . ';');

    try {
        $configService->configDir = $tempDir;
        $settings = new Settings($stored);

        expect($settings->getEnabledWidgetTypeSettingsOptions())->toBe($settings->getWidgetTypeOptions())
            ->and($settings->getDefaultWidgetTypeSettingsOptions())->toBe($settings->getWidgetTypeOptions())
            ->and($settings->getDefaultWidgetPeriodSettingsOptions())->toBe($settings->getWidgetPeriodOptions())
            ->and($settings->getPeriodSettingsRows(true))->toBe($settings->getPeriodSettingsRows());
    } finally {
        $configService->configDir = $configDir;
        FileHelper::removeDirectory($tempDir);
    }
});

it('lets an unavailable type and period be turned off', function() {
    $settings = saveWidgetsPage(false, function(array $fields): array {
        $fields['enabledWidgetTypes'] = array_values(array_diff($fields['enabledWidgetTypes'], [UnavailableHeatmap::class]));

        foreach ($fields['periodSettings'] as &$row) {
            if ($row['id'] === UnavailableQuarter::class) {
                $row['enabled'] = '';
            }
        }

        return $fields;
    });

    expect($settings->getEnabledWidgetTypes())->toEqualCanonicalizing([Counter::class, Line::class, Table::class])
        ->and(enabledPeriodClasses($settings))->toEqualCanonicalizing([Today::class, Last7Days::class, Last30Days::class]);
});

it('leaves no blank divider row once an unavailable period is off', function(bool $turnedOffOnPage) {
    if ($turnedOffOnPage) {
        $settings = saveWidgetsPage(false, function(array $fields): array {
            $ids = array_column($fields['periodSettings'], 'id');
            expect($ids)->toContain(UnavailableQuarter::class);

            foreach ($fields['periodSettings'] as &$row) {
                $row['enabled'] = $row['id'] === UnavailableQuarter::class ? '' : '1';
            }

            return $fields;
        }, true);
    } else {
        toggleUnavailableTypes(true);
        $stored = unavailableTypeSettings();

        foreach ($stored['periodSettings'] as &$row) {
            $row['enabled'] = $row['id'] === UnavailableQuarter::class ? '' : '1';
        }

        $settings = new Settings($stored);
    }

    $dividers = array_filter(array_column($settings->periodSettings, 'id'), fn($id) => str_starts_with($id, 'divider'));
    toggleUnavailableTypes(false);
    $rowIds = array_column($settings->getPeriodSettingsRows(), 'id');

    // The custom group's divider is stored as on, and has no row of its own while the module is off.
    expect(array_diff($dividers, $rowIds))->not->toBe([])
        ->and(array_column($settings->getPeriodSettingsRows(true), 'id'))->toBe($rowIds);
})->with([
    'stored as off' => [false],
    'turned off on the page' => [true],
]);

it('keeps the divider with an unavailable period that is on', function() {
    toggleUnavailableTypes(true);
    $stored = unavailableTypeSettings();
    $stored['periodSettings'] = array_map(fn(array $row) => ['enabled' => '1'] + $row, $stored['periodSettings']);
    toggleUnavailableTypes(false);

    expect(array_column((new Settings($stored))->getPeriodSettingsRows(true), 'id'))->toBe(array_column($stored['periodSettings'], 'id'));
});

it('keeps an unavailable default widget type', function() {
    expect(saveWidgetsPage(false)->defaultWidgetConfig['type'])->toBe(UnavailableHeatmap::class);
});

it('keeps an unavailable default period', function() {
    expect(saveWidgetsPage(false)->defaultWidgetConfig['period'])->toBe(UnavailableQuarter::class);
});

it('keeps an unavailable period enabled', function() {
    expect(enabledPeriodClasses(saveWidgetsPage(false)))->toContain(UnavailableQuarter::class);
});

it('keeps all four when the page is saved with the module on', function() {
    $settings = saveWidgetsPage(true);

    expect($settings->getEnabledWidgetTypes())->toContain(UnavailableHeatmap::class)
        ->and($settings->defaultWidgetConfig['type'])->toBe(UnavailableHeatmap::class)
        ->and($settings->defaultWidgetConfig['period'])->toBe(UnavailableQuarter::class)
        ->and(enabledPeriodClasses($settings))->toContain(UnavailableQuarter::class);
});

it('a type and period turned off on the page stay off', function() {
    $settings = saveWidgetsPage(true, function(array $fields): array {
        $fields['enabledWidgetTypes'] = array_values(array_diff($fields['enabledWidgetTypes'], [UnavailableHeatmap::class, Table::class]));

        foreach ($fields['periodSettings'] as &$row) {
            if (in_array($row['id'], [UnavailableQuarter::class, Last7Days::class], true)) {
                $row['enabled'] = '';
            }
        }

        return $fields;
    });

    expect($settings->getEnabledWidgetTypes())->toEqualCanonicalizing([Counter::class, Line::class])
        ->and(enabledPeriodClasses($settings))->toEqualCanonicalizing([Today::class, Last30Days::class]);
});

it('a built-in type and period that were already off are still off after a save without the module', function() {
    $settings = saveWidgetsPage(false);

    expect($settings->getEnabledWidgetTypes())->toContain(Counter::class, Line::class, Table::class)
        ->and($settings->getEnabledWidgetTypes())->not->toContain(Realtime::class)
        ->and(enabledPeriodClasses($settings))->toContain(Today::class, Last7Days::class, Last30Days::class)
        ->and(count(array_diff(enabledPeriodClasses($settings), [UnavailableQuarter::class])))->toBe(3);
});
