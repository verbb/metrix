<?php
namespace verbb\metrix\controllers;

use verbb\metrix\Metrix;
use verbb\metrix\base\Source;
use verbb\metrix\base\SourceInterface;
use verbb\metrix\helpers\Plugin;

use Craft;
use craft\helpers\ArrayHelper;
use craft\helpers\Json;
use craft\web\Controller;

use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use Exception;
use ReflectionClass;

class SourcesController extends Controller
{
    // Public Methods
    // =========================================================================

    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        // Source actions are reachable through site action URLs too, so enforce the CP nav permission here.
        $this->requirePermission('metrix-sources');

        return true;
    }

    public function actionIndex(): Response
    {
        $sources = Metrix::$plugin->getSources()->getAllSources();

        return $this->renderTemplate('metrix/sources', [
            'sources' => $sources,
        ]);
    }

    public function actionEdit(?string $handle = null, SourceInterface $source = null): Response
    {
        $sourcesService = Metrix::$plugin->getSources();

        if ($source === null) {
            if ($handle !== null) {
                $source = $sourcesService->getSourceByHandle($handle);

                if ($source === null) {
                    throw new NotFoundHttpException('Source not found');
                }
            }
        }

        $allSourceTypes = $sourcesService->getAllSourceTypes();

        $sourceInstances = [];
        $sourceOptions = [];

        foreach ($allSourceTypes as $sourceType) {
            /** @var SourceInterface $sourceInstance */
            $sourceInstance = Craft::createObject($sourceType);

            if ($source === null) {
                $source = $sourceInstance;
            }

            $sourceInstances[$sourceType] = $sourceInstance;

            $sourceOptions[] = [
                'value' => $sourceType,
                'label' => $sourceInstance::displayName(),
            ];
        }

        // Sort them by name
        ArrayHelper::multisort($sourceOptions, 'label');

        if ($handle && $sourcesService->getSourceByHandle($handle)) {
            $title = trim($source->name) ?: Craft::t('metrix', 'Edit Source');
        } else {
            $title = Craft::t('metrix', 'Create a new source');
        }

        Plugin::registerAsset('src/apps/sources/metrix-sources.js');
        $this->view->registerJs('new Craft.Metrix.SourceConnect(' . Json::encode([
            'connected' => $source->isConnected(),
        ]) . ');');

        return $this->renderTemplate('metrix/sources/_edit', [
            'title' => $title,
            'source' => $source,
            'sourceOptions' => $sourceOptions,
            'sourceInstances' => $sourceInstances,
            'sourceTypes' => $allSourceTypes,
        ]);
    }

    public function actionSave(): ?Response
    {
        $this->requirePostRequest();

        $sourcesService = Metrix::$plugin->getSources();
        $sourceId = $this->request->getParam('sourceId') ?: null;
        $type = $this->request->getParam('type');
        $oldSource = null;

        if ($sourceId) {
            $oldSource = $sourcesService->getSourceById($sourceId);

            if (!$oldSource) {
                throw new BadRequestHttpException("Invalid source ID: $sourceId");
            }
        }

        $source = $sourcesService->createSource([
            'id' => $sourceId,
            'type' => $type,
            'name' => $this->request->getParam('name'),
            'handle' => $this->request->getParam('handle'),
            'enabled' => (bool)$this->request->getParam('enabled'),
            'settings' => $this->request->getParam("types.$type"),
        ]);

        // The posted settings can't change which source this is.
        $source->id = $sourceId ? (int)$sourceId : null;
        $source->handle = $this->request->getParam('handle');

        if (!$this->_validateProtectedSettings($source, $oldSource) || !$sourcesService->saveSource($source)) {
            return $this->asModelFailure($source, Craft::t('metrix', 'Couldn’t save source.'), 'source');
        }

        return $this->asModelSuccess($source, Craft::t('metrix', 'Source saved.'), 'source');
    }

    public function actionReorder(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $sourceIds = Json::decode($this->request->getRequiredBodyParam('ids'));
        Metrix::$plugin->getSources()->reorderSources($sourceIds);

        return $this->asSuccess();
    }

    public function actionDelete(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $sourceId = $this->request->getRequiredBodyParam('id');

        Metrix::$plugin->getSources()->deleteSourceById($sourceId);

        return $this->asSuccess();
    }

    public function actionRefreshSettings(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $sourcesService = Metrix::$plugin->getSources();

        $sourceData = $this->request->getBodyParam('sourceData', []);
        $sourceHandle = $this->request->getRequiredBodyParam('source');
        $setting = $this->request->getRequiredBodyParam('setting');

        $source = $sourcesService->getSourceByHandle($sourceHandle);

        if (!$source) {
            throw new BadRequestHttpException("Invalid source: $sourceHandle");
        }

        if (!is_array($sourceData)) {
            throw new BadRequestHttpException('Invalid source settings.');
        }

        $savedSource = clone $source;

        // Set any settings provided by this call to the source
        $source->setAttributes(array_intersect_key($sourceData, array_flip($source->settingsAttributes())), false);

        if (!$this->_validateProtectedSettings($source, $savedSource)) {
            $message = implode(' ', $source->getFirstErrors());

            return $this->asFailure($message, ['error' => $message]);
        }

        return $this->asJson($source->getSourceSettings($setting, false));
    }

    public function actionCheckConnection(): Response
    {
        $this->requirePostRequest();

        $request = $this->request;
        $type = $request->getParam('type');
        $sourceId = $request->getParam('sourceId');

        if (!$sourceId) {
            return $this->asFailure(Craft::t('metrix', 'Unknown source: “{id}”', ['id' => $sourceId]));
        }

        $source = Metrix::$plugin->getSources()->getSourceById($sourceId);

        if (!$source::supportsConnection()) {
            return $this->asFailure(Craft::t('metrix', '“{id}” does not support connection.', ['id' => $sourceId]));
        }

        try {
            // Check to see if it's valid. Exceptions help to provide errors nicely
            return $this->asJson([
                'success' => $source->checkConnection(false),
            ]);
        } catch (Exception $e) {
            return $this->asFailure($e->getMessage());
        }
    }


    // Private Methods
    // =========================================================================

    /**
     * Only admins can choose which environment variables a source reads and where it sends its credentials. Saved values
     * and values from `config/metrix.php` are fine.
     */
    private function _validateProtectedSettings(SourceInterface $source, ?SourceInterface $savedSource): bool
    {
        if (Craft::$app->getUser()->getIsAdmin()) {
            return true;
        }

        $overrides = Metrix::$plugin->getSources()->getSourceOverrides((string)$source->handle);
        $defaults = (new ReflectionClass($source))->getDefaultProperties();
        $savedSettings = $savedSource && get_class($savedSource) === get_class($source) ? $savedSource->getSettings() : $defaults;

        $endpointAttributes = $source instanceof Source ? $source->getEndpointAttributes() : [];

        // Another handle can bring in credentials from `config/metrix.php`, so don't send those to this source's own URL.
        $overridesCredentials = (bool)array_diff(array_intersect(array_keys($overrides), $source->settingsAttributes()), $endpointAttributes);
        $endpointSettings = $overridesCredentials && $savedSource?->handle !== $source->handle ? $defaults : $savedSettings;

        foreach ($source->getSettings() as $attribute => $value) {
            if (array_key_exists($attribute, $overrides) && $overrides[$attribute] === $value) {
                continue;
            }

            if (in_array($attribute, $endpointAttributes, true) && rtrim((string)$value, '/') !== rtrim((string)($endpointSettings[$attribute] ?? ''), '/')) {
                $source->addError($attribute, Craft::t('metrix', 'Only admins can set this URL.'));
            } elseif ($value !== ($savedSettings[$attribute] ?? null) && $this->_hasReference($value)) {
                $source->addError($attribute, Craft::t('metrix', 'Only admins can use environment variables and aliases here.'));
            }
        }

        return !$source->hasErrors();
    }

    private function _hasReference(mixed $value): bool
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if ($this->_hasReference($item)) {
                    return true;
                }
            }

            return false;
        }

        // The forms that `App::parseEnv()` replaces.
        return is_string($value) && preg_match('/^@|\$\{|(^|\/)\$\w/', $value) === 1;
    }
}
