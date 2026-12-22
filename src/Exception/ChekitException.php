<?php

declare(strict_types=1);

namespace Chekit\Exception;

/**
 * Base class of every exception the SDK throws. Catch it to handle any Chekit failure.
 */
class ChekitException extends \RuntimeException
{
}
