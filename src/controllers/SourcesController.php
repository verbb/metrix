<?php
namespace verbb\metrix\controllers;

use verbb\metrix\Metrix;
use verbb\metrix\base\CredentialSourceInterface;
use verbb\metrix\base\CredentialsSource;
use verbb\metrix\base\SourceInterface;
use verbb\metrix\helpers\Plugin;
use verbb\metrix\helpers\SourceSecurity;
use verbb\metrix\sources\MissingSource;

use Craft;
use craft\helpers\ArrayHelper;
use craft\helpers\Json;
use craft\web\Controller;

use yii\db\Exception as DbException;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use Exception;

use verbb\base\helpers\EnvironmentSettings;
use verbb\base\models\EnvironmentSettingsViolation;

class SourcesController extends Controller
{
    // Public Methods
    // =========================================================================

    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        // Match CP nav: sources management is not covered by dashboard-only grants.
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

    public function actionEdit(?string $handle = null, ?SourceInterface $source = null): Response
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
            /* @var SourceInterface $sourceInstance */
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

        // Keep a source with a missing provider class on its own type, rather than letting the select fall back to the
        // first provider, which a save would then convert it to.
        if ($source instanceof MissingSource && !in_array($source->expectedType, $allSourceTypes, true)) {
            array_unshift($sourceOptions, [
                'value' => $source->expectedType,
                'label' => $source->expectedType,
            ]);
        }

        if ($handle && $sourcesService->getSourceByHandle($handle)) {
            $title = trim($source->name) ?: Craft::t('metrix', 'Edit Source');
        } else {
            $title = Craft::t('metrix', 'Create a new source');
        }

        Plugin::registerSourcesCpJs();

        if ($source->id && $source->supportsConnection()) {
            Plugin::registerSourcesAssets();
        }

        $canManageSourceCredentials = Craft::$app->getUser()->checkPermission(Metrix::MANAGE_SOURCE_CREDENTIALS_PERMISSION);
        $settingsSource = $canManageSourceCredentials ? $source : SourceSecurity::redactedSource($source);
        $settingsSourceInstances = array_map(
            static fn(SourceInterface $sourceInstance): SourceInterface => $canManageSourceCredentials
                ? $sourceInstance
                : SourceSecurity::redactedSource($sourceInstance),
            $sourceInstances,
        );

        return $this->renderTemplate('metrix/sources/_edit', [
            'title' => $title,
            'source' => $source,
            'sourceOptions' => $sourceOptions,
            'settingsSource' => $settingsSource,
            'settingsSourceInstances' => $settingsSourceInstances,
            'sourceTypes' => $allSourceTypes,
        ]);
    }

    public function actionSave(): ?Response
    {
        $this->requirePostRequest();

        $sourcesService = Metrix::$plugin->getSources();
        $sourceId = $this->request->getParam('sourceId') ?: null;
        $type = $this->request->getParam('type');
        // Validation trims the handle before it's saved, so trim it now for the config lookups and checks to use the same one.
        $handle = trim((string)$this->request->getParam('handle'));
        $oldSource = null;
        $storedSource = null;

        if ($sourceId) {
            $oldSource = $sourcesService->getSourceById($sourceId);
            $storedSource = $sourcesService->getStoredSourceById($sourceId);

            if (!$oldSource || !$storedSource) {
                throw new BadRequestHttpException("Invalid source ID: $sourceId");
            }
        }

        // A source with a missing provider class has no settings form, so unless another provider is picked, save it
        // with its stored type and settings, ready for when the class is available again.
        $keepMissingProvider = $storedSource instanceof MissingSource && (!$type || $type === $storedSource->expectedType);

        // The credential checks depend on the provider class. PHP can load a class under a name in another case once it's in memory, so only take the exact name of a registered provider, or the one this source already uses.
        $usesSavedProvider = $storedSource && !$storedSource instanceof MissingSource && $type === get_class($storedSource);

        if (!$keepMissingProvider && !$usesSavedProvider && !in_array($type, $sourcesService->getAllSourceTypes(), true)) {
            throw new BadRequestHttpException('Invalid source type.');
        }

        if ($keepMissingProvider) {
            $source = clone $storedSource;
            $source->name = $this->request->getParam('name');
            $source->handle = $handle;
            $source->enabled = (bool)$this->request->getParam('enabled');
        } else {
            $source = $sourcesService->createSource([
                'id' => $sourceId,
                'type' => $type,
                'name' => $this->request->getParam('name'),
                'handle' => $handle,
                'enabled' => (bool)$this->request->getParam('enabled'),
                'settings' => $this->request->getParam("types.$type"),
            ]);
        }

        // Source identity is authorised by the request's source ID, not provider settings.
        $source->id = $sourceId ? (int)$sourceId : null;

        $canManageSourceCredentials = Craft::$app->getUser()->checkPermission(Metrix::MANAGE_SOURCE_CREDENTIALS_PERMISSION);
        $responseSource = $canManageSourceCredentials ? $source : SourceSecurity::redactedSource($source);
        $sourceToSave = $source;

        // Redaction can't tell which of a missing provider's settings are credentials, so leave them all out.
        if (!$canManageSourceCredentials && $responseSource instanceof MissingSource) {
            $responseSource->settings = null;
        }

        if ($oldSource && !$canManageSourceCredentials) {
            // Read the posted settings as `createSource()` does, so an endpoint the form leaves out keeps its saved value.
            $postedSettings = Json::decodeIfJson($this->request->getParam("types.$type"));
            $sourceToSave = SourceSecurity::prepareDelegatedSource($source, $oldSource, is_array($postedSettings) ? $postedSettings : []);
        }

        $validDelegatedChange = $this->_validateDelegatedSourceChange($sourceToSave, $oldSource);

        if (
            $oldSource
            && $storedSource
            && !$canManageSourceCredentials
            && $sourceToSave->handle !== $oldSource->handle
            && SourceSecurity::hasProtectedConfigurationOverrides($oldSource, $storedSource)
        ) {
            $sourceToSave->addError('handle', Craft::t('metrix', 'You do not have permission to rename a source with protected configuration overrides.'));
            $validDelegatedChange = false;
        }

        // Config overrides follow the handle, so a new handle could give this source an endpoint or credentials the user can't see. Compare the trimmed handle, as validation trims it before saving.
        $targetHandle = trim((string)$sourceToSave->handle);

        if (
            $oldSource
            && !$canManageSourceCredentials
            && $targetHandle !== $oldSource->handle
            && $sourcesService->getSourceOverrides($targetHandle) !== []
        ) {
            $sourceToSave->addError('handle', Craft::t('metrix', 'You do not have permission to use a handle that has configuration overrides.'));
            $validDelegatedChange = false;
        }

        if (!$validDelegatedChange) {
            if ($responseSource !== $sourceToSave) {
                $responseSource->addErrors($sourceToSave->getErrors());
            }

            return $this->asModelFailure($responseSource, Craft::t('metrix', 'Couldn’t save source.'), 'source', SourceSecurity::responseData($responseSource));
        }

        $settingsForPersistence = null;

        // The kept settings are the stored ones already, and a missing source's getSettings() wraps them.
        if ($storedSource && !$canManageSourceCredentials && !$keepMissingProvider) {
            $settingsForPersistence = SourceSecurity::settingsForPersistence($sourceToSave, $storedSource);
        }

        if (!$sourcesService->saveSource($sourceToSave, true, $settingsForPersistence)) {
            if ($responseSource !== $sourceToSave) {
                $responseSource->addErrors($sourceToSave->getErrors());
            }

            $message = Craft::t('metrix', 'Couldn’t save source.');

            // The form has no credential fields for this user, so nothing on it would show what's missing.
            if (!$canManageSourceCredentials && SourceSecurity::isMissingRequiredCredentials($sourceToSave)) {
                $message = Craft::t('metrix', 'Couldn’t save source. Its credentials have to be added before it can be enabled. Turn Enabled off to save it without them.');
            }

            return $this->asModelFailure($responseSource, $message, 'source', SourceSecurity::responseData($responseSource));
        }

        $responseSource->id = $sourceToSave->id;

        return $this->asModelSuccess($responseSource, Craft::t('metrix', 'Source saved.'), 'source', SourceSecurity::responseData($responseSource));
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

        $sourceId = $this->request->getBodyParam('sourceId') ?: $this->request->getRequiredBodyParam('id');

        Metrix::$plugin->getSources()->deleteSourceById($sourceId);

        return $this->asSuccess(Craft::t('metrix', 'Source deleted.'));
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

        $originalSource = clone $source;
        $allowedAttributes = array_flip($source->settingsAttributes());

        // A refresh may overlay only provider settings; base model state and
        // config-owned values are not transient request inputs.
        $providerData = array_intersect_key($sourceData, $allowedAttributes);
        $source->setAttributes(array_diff_key($providerData, $this->_hiddenConfigCredentials($source, $providerData)), false);

        if (!Craft::$app->getUser()->checkPermission(Metrix::MANAGE_SOURCE_CREDENTIALS_PERMISSION)) {
            $source = SourceSecurity::prepareDelegatedSource($source, $originalSource);
        }

        if (!$this->_validateDelegatedSourceChange($source, $originalSource)) {
            return $this->asJson([
                'error' => implode(' ', $source->getErrorSummary(true)),
            ]);
        }

        try {
            return $this->asJson($source->getSourceSettings($setting, false));
        } catch (DbException $e) {
            // The options are saved as well. That failing isn't something the provider said, so leave it to Craft.
            throw $e;
        } catch (Exception $e) {
            // The message can hold the provider's whole answer, so only people who can use Connect are shown it here.
            if (!Craft::$app->getUser()->checkPermission(Metrix::MANAGE_SOURCE_CREDENTIALS_PERMISSION)) {
                throw $e;
            }

            // Craft hides the message of an exception it handles itself unless Dev Mode is on.
            return $this->asJson([
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function actionCheckConnection(): Response
    {
        $this->requirePostRequest();
        $this->requirePermission(Metrix::MANAGE_SOURCE_CREDENTIALS_PERMISSION);

        $request = $this->request;
        $type = $request->getParam('type');
        $sourceId = $request->getParam('sourceId');

        if (!$sourceId) {
            return $this->asFailure(Craft::t('metrix', 'Unknown source: “{id}”', ['id' => $sourceId]));
        }

        $source = Metrix::$plugin->getSources()->getSourceById($sourceId);

        if (!$source) {
            return $this->asFailure(Craft::t('metrix', 'Unknown source: “{id}”', ['id' => $sourceId]));
        }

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

    private function _validateDelegatedSourceChange(SourceInterface $source, ?SourceInterface $original): bool
    {
        if (Craft::$app->getUser()->checkPermission(Metrix::MANAGE_SOURCE_CREDENTIALS_PERMISSION)) {
            return $this->_validateCredentialSourceChange($source, $original);
        }

        return SourceSecurity::validateDelegatedChange($source, $original);
    }

    /**
     * Returns the credentials posted blank only because the form hides the value written in `config/metrix.php`. A
     * refresh with a different endpoint returns none, so a hidden credential is never sent to an address that isn't saved.
     */
    private function _hiddenConfigCredentials(SourceInterface $source, array $sourceData): array
    {
        if (!$source instanceof CredentialSourceInterface) {
            return [];
        }

        foreach ($source instanceof CredentialsSource ? $source->getEndpointAttributes() : [] as $attribute) {
            if (array_key_exists($attribute, $sourceData) && ($sourceData[$attribute] ?? '') !== ($source->$attribute ?? '')) {
                return [];
            }
        }

        $overrides = Metrix::$plugin->getSources()->getSourceOverrides($source->handle);
        $credentials = array_intersect_key($sourceData, $overrides, array_flip($source->getCredentialAttributes()));

        return array_filter($credentials, fn($value) => $value === null || $value === '' || $value === []);
    }

    /**
     * Credential managers who aren't admins can enter credentials, but can't add environment variable references or
     * send credentials they can't see to a new endpoint or provider. Both sides are compared as the source runs,
     * including config overrides, because config wins over posted values and its credentials are hidden in the form.
     */
    private function _validateCredentialSourceChange(SourceInterface $source, ?SourceInterface $original): bool
    {
        $settings = $source->getSettings();
        $overrides = $source->handle ? Metrix::$plugin->getSources()->getSourceOverrides($source->handle) : [];
        $stored = array_merge($original?->getSettings() ?? [], $overrides);

        // Any saved reference counts as a credential, as ordinary settings such as a site ID are sent along with it.
        $credentials = array_keys(array_filter($stored, fn($value) => EnvironmentSettings::containsReference($value)));

        // Config credentials that aren't references are masked in the form, so they're hidden from this user too.
        if ($source instanceof CredentialSourceInterface) {
            $credentials = array_merge($credentials, array_intersect($source->getCredentialAttributes(), array_keys($overrides)));
        }

        // A setting the new provider doesn't have can't carry a saved credential over.
        $credentials = array_values(array_intersect(array_unique($credentials), array_keys($settings)));
        $destinations = $source instanceof CredentialsSource ? $source->getEndpointAttributes() : [];

        // A rename can bring in credentials from the new handle's config. Unless that config sets the endpoint too, they'd go to one that was only ever saved for this source's own credentials.
        if ($original && $source->handle !== $original->handle && !EnvironmentSettings::isTrusted()) {
            $originalSettings = $original->getSettings();
            $newCredentials = array_filter($credentials, fn($attribute) => !empty($overrides[$attribute]) && $overrides[$attribute] !== ($originalSettings[$attribute] ?? null));
            $ownEndpoints = array_filter($destinations, fn($attribute) => !array_key_exists($attribute, $overrides) && !empty($settings[$attribute]));

            if ($newCredentials && $ownEndpoints) {
                $source->addError('handle', Craft::t('metrix', 'You do not have permission to use a handle that has configuration overrides.'));

                return false;
            }
        }

        $providerChanged = $original && get_class($source) !== get_class($original);

        $violation = EnvironmentSettings::violation($settings, $stored, $credentials, true, $providerChanged, $destinations);

        if (!$violation) {
            return true;
        }

        $message = $violation->reason === EnvironmentSettingsViolation::REFERENCE
            ? Craft::t('metrix', 'Only admins can use environment variables here.')
            : Craft::t('metrix', 'Enter the credentials again after changing where this connects.');

        $source->addError($violation->getAttribute() ?? 'type', $message);

        return false;
    }
}
