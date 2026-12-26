<?php
namespace verbb\metrix\exceptions;

use yii\base\InvalidArgumentException;

/**
 * Thrown when no address could be found for a provider's hostname, such as while the server's DNS is unavailable.
 */
class ProviderLookupException extends InvalidArgumentException
{
}
