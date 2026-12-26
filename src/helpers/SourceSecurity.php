<?php
namespace verbb\metrix\helpers;

use verbb\metrix\base\CredentialSourceInterface;
use verbb\metrix\base\CredentialsSource;
use verbb\metrix\base\SourceInterface;
use verbb\metrix\Metrix;
use verbb\metrix\sources\MissingSource;

use Craft;
use craft\helpers\App;

class SourceSecurity
{
    // Static Methods
    // =========================================================================

    /**
     * Build provider-template variables without exposing protected settings to
     * users who can edit a source but cannot manage its credentials.
     */
    public static function settingsTemplateVariables(SourceInterface $source): array
    {
        $canManageSourceCredentials = Craft::$app->getUser()->checkPermission(Metrix::MANAGE_SOURCE_CREDENTIALS_PERMISSION);

        return [
            'source' => $canManageSourceCredentials
                ? self::_sourceWithoutResolvedConfigurationCredentials($source)
                : self::redactedSource($source),
            'canManageSourceCredentials' => $canManageSourceCredentials,
            'hasSavedCredentials' => self::hasSavedCredentials($source),
        ];
    }

    /**
     * Build the data for a JSON response that returns a source, without credentials written in `config/metrix.php`. The
     * settings form hides those from everyone as well.
     */
    public static function responseData(SourceInterface $source): array
    {
        return [
            'source' => self::_sourceWithoutResolvedConfigurationCredentials($source)->toArray(),
        ];
    }

    /**
     * Whether any credentials are saved for a source, or set for it in `config/metrix.php`. The source can be a redacted
     * copy, so this reads the saved one. It only says that credentials exist, never which ones or what they are.
     */
    public static function hasSavedCredentials(SourceInterface $source): bool
    {
        $savedSource = $source->id ? Metrix::$plugin->getSources()->getSourceById($source->id) : null;

        if (!$savedSource instanceof CredentialSourceInterface || get_class($savedSource) !== get_class($source)) {
            return false;
        }

        $settings = $savedSource->getSettings();

        foreach ($savedSource->getCredentialAttributes() as $attribute) {
            if (!self::_isEmptySubmission($settings[$attribute] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether validation refused to enable a source because a protected setting is blank. The form doesn't show those
     * settings, or their errors, to users who can't manage credentials.
     */
    public static function isMissingRequiredCredentials(SourceInterface $source): bool
    {
        $settings = $source->getSettings();

        foreach (self::_protectedAttributes($source) as $attribute) {
            if ($source->enabled && $source->hasErrors($attribute) && self::_isEmptySubmission($settings[$attribute] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Return a detached source model with credentials and indirect configuration
     * references replaced by neutral values.
     */
    public static function redactedSource(SourceInterface $source): SourceInterface
    {
        $redacted = clone $source;
        $settings = $source->getSettings();

        foreach (self::_protectedAttributes($source) as $attribute) {
            if (array_key_exists($attribute, $settings)) {
                $redacted->{$attribute} = self::_redactedValue($settings[$attribute]);
            }
        }

        if (isset($redacted->cache['_settingsKey'])) {
            $redacted->cache['_settingsKey'] = $redacted->getCacheKey();
        }

        return $redacted;
    }

    /**
     * Restore protected values omitted by the redacted delegated-manager form.
     * Explicit non-empty changes remain in place so validation still rejects them.
     * When the submitted settings are given, an endpoint they leave out is restored too, as the form doesn't render it and its class default may not be empty.
     */
    public static function prepareDelegatedSource(SourceInterface $source, SourceInterface $original, ?array $submittedSettings = null): SourceInterface
    {
        if (get_class($source) !== get_class($original)) {
            return $source;
        }

        $prepared = clone $source;
        $settings = $source->getSettings();
        $originalSettings = $original->getSettings();
        $omittedEndpoints = $submittedSettings !== null && $original instanceof CredentialsSource
            ? array_diff($original->getEndpointAttributes(), array_keys($submittedSettings))
            : [];

        foreach (self::_protectedAttributes($original) as $attribute) {
            $value = $settings[$attribute] ?? null;
            $omitted = in_array($attribute, $omittedEndpoints, true);

            if (!$omitted && array_key_exists($attribute, $settings) && !self::_isEmptySubmission($value)) {
                continue;
            }

            if (array_key_exists($attribute, $originalSettings)) {
                $prepared->{$attribute} = $originalSettings[$attribute];
            }
        }

        return $prepared;
    }

    /**
     * Keep credentials and indirect configuration references behind the dedicated
     * permission while allowing delegated managers to update ordinary settings.
     */
    public static function validateDelegatedChange(SourceInterface $source, ?SourceInterface $original = null): bool
    {
        $settings = $source->getSettings();
        $originalSettings = $original?->getSettings() ?? [];
        $credentialAttributes = $source instanceof CredentialSourceInterface ? $source->getCredentialAttributes() : [];
        $valid = true;

        if ($original && get_class($source) !== get_class($original)) {
            $source->addError('type', Craft::t('metrix', 'You do not have permission to change a source’s provider type.'));
            $valid = false;
        }

        foreach ($credentialAttributes as $attribute) {
            if (self::_valuesDiffer($settings[$attribute] ?? null, $originalSettings[$attribute] ?? null)) {
                $source->addError($attribute, Craft::t('metrix', 'You do not have permission to add or change source credentials.'));
                $valid = false;
            }
        }

        foreach ($settings as $attribute => $value) {
            if (in_array($attribute, $credentialAttributes, true)) {
                continue;
            }

            if (self::_containsReference($value) && ($original === null || ($originalSettings[$attribute] ?? null) !== $value)) {
                $source->addError($attribute, Craft::t('metrix', 'You do not have permission to add or change environment-variable and alias references.'));
                $valid = false;
            }
        }

        if ($original && $source instanceof CredentialsSource) {
            foreach ($source->getEndpointAttributes() as $attribute) {
                if (($settings[$attribute] ?? null) !== ($originalSettings[$attribute] ?? null)) {
                    $source->addError($attribute, Craft::t('metrix', 'You do not have permission to change where source credentials are sent.'));
                    $valid = false;
                }
            }
        }

        return $valid;
    }

    /**
     * Preserve protected database values when config overrides mask them on the
     * runtime source used for validation.
     */
    public static function settingsForPersistence(SourceInterface $source, SourceInterface $storedSource): array
    {
        $settings = $source->getSettings();
        $storedSettings = $storedSource->getSettings();
        $protectedAttributes = array_unique(array_merge(
            self::_protectedAttributes($source),
            self::_protectedAttributes($storedSource),
        ));

        foreach ($protectedAttributes as $attribute) {
            if (array_key_exists($attribute, $storedSettings)) {
                $settings[$attribute] = $storedSettings[$attribute];
            } else {
                unset($settings[$attribute]);
            }
        }

        return $settings;
    }

    /**
     * Whether handle-keyed configuration changes any protected effective value.
     */
    public static function hasProtectedConfigurationOverrides(SourceInterface $source, SourceInterface $storedSource): bool
    {
        $settings = $source->getSettings();
        $storedSettings = $storedSource->getSettings();
        $protectedAttributes = array_unique(array_merge(
            self::_protectedAttributes($source),
            self::_protectedAttributes($storedSource),
        ));

        foreach ($protectedAttributes as $attribute) {
            if (self::_valuesDiffer($settings[$attribute] ?? null, $storedSettings[$attribute] ?? null)) {
                return true;
            }
        }

        return false;
    }


    // Private Methods
    // =========================================================================

    private static function _sourceWithoutResolvedConfigurationCredentials(SourceInterface $source): SourceInterface
    {
        if (!$source->handle) {
            return $source;
        }

        $overrides = Metrix::$plugin->getSources()->getSourceOverrides($source->handle);

        // Nothing says which of a missing provider's settings are credentials, so leave out everything the config sets.
        if ($source instanceof MissingSource && $source->settings && $overrides) {
            $displaySource = clone $source;
            $displaySource->settings = array_diff_key($source->settings, $overrides);

            return $displaySource;
        }

        if (!$source instanceof CredentialSourceInterface) {
            return $source;
        }

        $displaySource = $source;

        foreach ($source->getCredentialAttributes() as $attribute) {
            if (!array_key_exists($attribute, $overrides) || self::_containsReference($overrides[$attribute])) {
                continue;
            }

            if ($displaySource === $source) {
                $displaySource = clone $source;
            }

            $displaySource->{$attribute} = self::_redactedValue($overrides[$attribute]);
        }

        return $displaySource;
    }

    private static function _redactedValue(mixed $value): mixed
    {
        return match (true) {
            is_string($value) => '',
            is_array($value) => [],
            is_bool($value) => false,
            is_int($value) => 0,
            is_float($value) => 0.0,
            default => null,
        };
    }

    private static function _isEmptySubmission(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }

    private static function _protectedAttributes(SourceInterface $source): array
    {
        $settings = $source->getSettings();
        $attributes = $source instanceof CredentialSourceInterface ? $source->getCredentialAttributes() : [];

        foreach ($settings as $attribute => $value) {
            if (self::_containsReference($value)) {
                $attributes[] = $attribute;
            }
        }

        if ($source instanceof CredentialsSource) {
            $attributes = array_merge($attributes, $source->getEndpointAttributes());
        }

        return array_values(array_unique($attributes));
    }

    private static function _valuesDiffer(mixed $value, mixed $originalValue): bool
    {
        if (($value === null || $value === '') && ($originalValue === null || $originalValue === '')) {
            return false;
        }

        return $value !== $originalValue;
    }

    private static function _containsReference(mixed $value): bool
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if (self::_containsReference($item)) {
                    return true;
                }
            }

            return false;
        }

        if (!is_string($value)) {
            return false;
        }

        return str_starts_with($value, '@')
            || preg_match('/^\$\w+$/', $value) === 1
            || preg_match('/\$\{\w+}/', $value) === 1
            || preg_match('/(?<=^|\/)\$\w+(?=$|\/)/', $value) === 1
            || (version_compare(Craft::$app->getVersion(), '5.11.0', '<') && preg_match('/(?<=^|\/)\$\w+(?=$|\/)?/', $value) === 1)
            || (preg_match('/\$(?:\{\w+}|\w+)/', $value) === 1 && App::parseEnv($value) !== $value);
    }
}
