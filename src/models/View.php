<?php
namespace verbb\metrix\models;

use verbb\metrix\records\View as ViewRecord;

use craft\base\Model;
use craft\helpers\Json;
use craft\validators\HandleValidator;
use craft\validators\UniqueValidator;

use DateTime;

class View extends Model
{
    // Properties
    // =========================================================================

    public ?int $id = null;
    public ?string $name = null;
    public ?string $handle = null;
    public ?array $settings = null;
    public ?int $sortOrder = null;
    public ?DateTime $dateCreated = null;
    public ?DateTime $dateUpdated = null;
    public ?string $uid = null;


    // Public Methods
    // =========================================================================

    public function defineRules(): array
    {
        $rules = parent::defineRules();
        $rules[] = [['name', 'handle'], 'trim'];
        $rules[] = [['name', 'handle'], 'required'];
        $rules[] = [['name', 'handle'], 'string', 'max' => 255];
        $rules[] = [['handle'], HandleValidator::class, 'reservedWords' => ['new', 'edit', 'title']];
        $rules[] = [['name', 'handle'], UniqueValidator::class, 'targetClass' => ViewRecord::class];

        return $rules;
    }

    public function __construct($config = [])
    {
        if (isset($config['settings']) && is_string($config['settings'])) {
            $decoded = Json::decodeIfJson($config['settings']);
            $config['settings'] = is_array($decoded) ? $decoded : [];
        }

        // Older saves stored a root path prefix as a path scope with no prefix. It filters nothing, and the edit form can't save it again.
        $scopeConfig = $config['settings']['analyticsScope'] ?? null;

        if (is_array($scopeConfig) && ($scopeConfig['mode'] ?? null) === AnalyticsScope::MODE_PATH && trim((string)($scopeConfig['pathPrefix'] ?? '')) === '') {
            unset($config['settings']['analyticsScope']);
        }

        parent::__construct($config);
    }

    public function getAnalyticsScope(): AnalyticsScope
    {
        return AnalyticsScope::fromConfig($this->settings['analyticsScope'] ?? null);
    }

    public function setAnalyticsScope(AnalyticsScope|array|null $scope): void
    {
        if ($this->settings === null) {
            $this->settings = [];
        }

        if ($scope === null) {
            unset($this->settings['analyticsScope']);

            return;
        }

        $model = $scope instanceof AnalyticsScope ? $scope : AnalyticsScope::fromConfig($scope);

        if ($model->mode === AnalyticsScope::MODE_NONE) {
            unset($this->settings['analyticsScope']);

            return;
        }

        $config = $model->toConfig();

        // A root path prefix matches every page, so it's stored as no scope. A blank prefix is kept so validation can flag it.
        if ($model->mode === AnalyticsScope::MODE_PATH && $config['pathPrefix'] === null && trim((string)$model->pathPrefix) !== '') {
            unset($this->settings['analyticsScope']);

            return;
        }

        $this->settings['analyticsScope'] = $config;
    }
}
