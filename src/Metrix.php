<?php
namespace verbb\metrix;

use verbb\metrix\base\PluginTrait;
use verbb\metrix\helpers\ProjectConfigHelper;
use verbb\metrix\integrations\McpTools;
use verbb\metrix\models\Settings;
use verbb\metrix\services\Presets;
use verbb\metrix\variables\MetrixVariable;

use Craft;
use craft\base\Model;
use craft\base\Plugin;
use craft\enums\CmsEdition;
use craft\events\RebuildConfigEvent;
use craft\events\RegisterComponentTypesEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\events\RegisterUserPermissionsEvent;
use craft\helpers\UrlHelper;
use craft\services\Mcp;
use craft\services\ProjectConfig;
use craft\services\UserPermissions;
use craft\services\Utilities;
use craft\web\UrlManager;
use craft\web\twig\variables\CraftVariable;

use verbb\auth\events\TokenEvent;
use verbb\auth\services\Tokens;

use yii\base\Event;

class Metrix extends Plugin
{
    // Constants
    // =========================================================================

    public const MANAGE_SOURCE_CREDENTIALS_PERMISSION = 'metrix-sources:credentials';

    // The dashboard's setup checklist only shows on installs from this date (UTC), so sites that update never see it.
    public const SETUP_CHECKLIST_SINCE = '2026-11-23';


    // Properties
    // =========================================================================

    public bool $hasCpSection = true;
    public bool $hasCpSettings = true;
    public string $schemaVersion = '1.1.1';


    // Traits
    // =========================================================================

    use PluginTrait;


    // Public Methods
    // =========================================================================

    public function init(): void
    {
        parent::init();

        self::$plugin = $this;

        $this->_registerVariables();
        $this->_registerProjectConfigEventListeners();

        if (Craft::$app->getRequest()->getIsCpRequest()) {
            $this->_registerCpRoutes();
        }

        if (Craft::$app->getRequest()->getIsSiteRequest()) {
            $this->_registerSiteRoutes();
        }

        if (Craft::$app->edition->value >= CmsEdition::Team->value) {
            $this->_registerPermissions();
        }

        // Bust widget caches when Auth deletes a Metrix OAuth token (expired refresh, disconnect, etc.).
        $this->_registerAuthTokenListeners();

        $this->_registerMcpSupport();

        $this->hasCpSection = $this->getSettings()->hasCpSection;
    }

    public function getPluginName(): string
    {
        return Craft::t('metrix', $this->getSettings()->pluginName);
    }

    public function getSettingsResponse(): mixed
    {
        return Craft::$app->getResponse()->redirect(UrlHelper::cpUrl('metrix/settings'));
    }

    public function getCpNavItem(): ?array
    {
        $nav = parent::getCpNavItem();

        $nav['label'] = $this->getPluginName();

        if (Craft::$app->getUser()->checkPermission('metrix-dashboard')) {
            $nav['subnav']['dashboard'] = [
                'label' => Craft::t('metrix', 'Dashboard'),
                'url' => 'metrix/dashboard',
            ];
        }

        if (Craft::$app->getUser()->checkPermission('metrix-sources')) {
            $nav['subnav']['sources'] = [
                'label' => Craft::t('metrix', 'Sources'),
                'url' => 'metrix/sources',
            ];
        }

        if (Craft::$app->getUser()->checkPermission('metrix-views')) {
            $nav['subnav']['views'] = [
                'label' => Craft::t('metrix', 'Views'),
                'url' => 'metrix/views',
            ];
        }

        if (Craft::$app->getUser()->getIsAdmin() && Craft::$app->getConfig()->getGeneral()->allowAdminChanges) {
            $nav['subnav']['settings'] = [
                'label' => Craft::t('metrix', 'Settings'),
                'url' => 'metrix/settings',
            ];
        }

        // No Metrix page the user can open means no section, rather than a nav item that leads to a permission error.
        if (empty($nav['subnav'])) {
            return null;
        }

        return $nav;
    }


    // Protected Methods
    // =========================================================================

    protected function createSettingsModel(): Settings
    {
        return new Settings();
    }


    // Private Methods
    // =========================================================================

    private function _registerCpRoutes(): void
    {
        Event::on(UrlManager::class, UrlManager::EVENT_REGISTER_CP_URL_RULES, function(RegisterUrlRulesEvent $event) {
            $event->rules['metrix'] = 'metrix/dashboard/section';
            $event->rules['metrix/dashboard'] = 'metrix/dashboard/index';
            $event->rules['metrix/sources'] = 'metrix/sources/index';
            $event->rules['metrix/sources/new'] = 'metrix/sources/edit';
            $event->rules['metrix/sources/<handle:{handle}>'] = 'metrix/sources/edit';
            $event->rules['metrix/views'] = 'metrix/views';
            $event->rules['metrix/views/new'] = 'metrix/views/edit';
            $event->rules['metrix/views/<handle:{handle}>'] = 'metrix/views/edit';
            $event->rules['metrix/settings'] = 'metrix/settings/index';
            $event->rules['metrix/settings/general'] = 'metrix/settings/index';
            $event->rules['metrix/settings/widgets'] = 'metrix/settings/widgets';
            $event->rules['metrix/settings/presets'] = 'metrix/presets/index';
            $event->rules['metrix/settings/presets/new'] = 'metrix/presets/edit';
            $event->rules['metrix/settings/presets/edit/<presetId:\d+>'] = 'metrix/presets/edit';

            if (Craft::$app->getConfig()->getGeneral()->headlessMode || !Craft::$app->getConfig()->getGeneral()->cpTrigger) {
                $event->rules['metrix/auth/callback'] = 'metrix/auth/callback';
            }
        });
    }

    private function _registerSiteRoutes(): void
    {
        Event::on(UrlManager::class, UrlManager::EVENT_REGISTER_SITE_URL_RULES, function(RegisterUrlRulesEvent $event) {
            $event->rules['metrix/auth/callback'] = 'metrix/auth/callback';
        });
    }

    private function _registerVariables(): void
    {
        Event::on(CraftVariable::class, CraftVariable::EVENT_INIT, function(Event $event) {
            $event->sender->set('metrix', MetrixVariable::class);
        });
    }

    private function _registerPermissions(): void
    {
        Event::on(UserPermissions::class, UserPermissions::EVENT_REGISTER_PERMISSIONS, function(RegisterUserPermissionsEvent $event) {
            $viewPermissions = [];

            foreach ($this->getViews()->getAllViews() as $view) {
                $suffix = ':' . $view->uid;
                $viewPermissions['metrix-dashboard' . $suffix] = ['label' => Craft::t('metrix', 'View “{type}” widgets', ['type' => $view->name])];
            }

            $event->permissions[] = [
                'heading' => Craft::t('metrix', 'Metrix'),
                'permissions' => [
                    'metrix-dashboard' => ['label' => Craft::t('metrix', 'Dashboard'), 'nested' => $viewPermissions],
                    'metrix-sources' => [
                        'label' => Craft::t('metrix', 'Sources'),
                        'nested' => [
                            self::MANAGE_SOURCE_CREDENTIALS_PERMISSION => ['label' => Craft::t('metrix', 'Manage source credentials and connections')],
                        ],
                    ],
                    'metrix-views' => ['label' => Craft::t('metrix', 'Manage views and dashboard layouts')],
                ],
            ];
        });
    }

    private function _registerProjectConfigEventListeners(): void
    {
        $projectConfigService = Craft::$app->getProjectConfig();

        $presetsService = $this->getPresets();

        $projectConfigService
            ->onAdd(Presets::CONFIG_PRESETS_KEY . '.{uid}', [$presetsService, 'handleChangedPreset'])
            ->onUpdate(Presets::CONFIG_PRESETS_KEY . '.{uid}', [$presetsService, 'handleChangedPreset'])
            ->onRemove(Presets::CONFIG_PRESETS_KEY . '.{uid}', [$presetsService, 'handleDeletedPreset']);

        Event::on(ProjectConfig::class, ProjectConfig::EVENT_REBUILD, function(RebuildConfigEvent $event) {
            $event->config['metrix'] = ProjectConfigHelper::rebuildProjectConfig();
        });
    }

    private function _registerMcpSupport(): void
    {
        // Craft's MCP server arrived in 5.12, after Metrix's minimum Craft version.
        if (class_exists(Mcp::class)) {
            Event::on(Mcp::class, Mcp::EVENT_REGISTER_CAPABILITY_TYPES, function(RegisterComponentTypesEvent $event) {
                $event->types[] = McpTools::class;
            });
        }
    }

    private function _registerAuthTokenListeners(): void
    {
        // When Auth drops a dead refresh token (or any Metrix token is deleted), clear widget caches.
        Event::on(Tokens::class, Tokens::EVENT_AFTER_DELETE_TOKEN, function(TokenEvent $event) {
            $token = $event->token;

            if (!$token || $token->ownerHandle !== 'metrix' || !$token->reference) {
                return;
            }

            // A failed uninstall on MySQL can drop the tables but leave the plugin installed, and retrying it deletes
            // the remaining tokens with no sources table to look them up in.
            if (!Craft::$app->getDb()->tableExists('{{%metrix_sources}}')) {
                return;
            }

            $source = $this->getSources()->getSourceById((int)$token->reference);

            if ($source) {
                $this->getSources()->invalidateWidgetDataCache($source);
            }
        });
    }
}
