<?php
namespace verbb\metrix\exceptions;

use Exception;

/**
 * Thrown when another request held a widget's data lock for too long. Asking again later usually works.
 */
class WidgetDataLockException extends Exception
{
}
