<?php

declare(strict_types=1);

namespace Chekit\Exception;

/**
 * No answer from the API (DNS, TLS, timeout, refused connection), after the client's own
 * retries. For a POST, retry with the same Idempotency-Key: if the first request did arrive,
 * you get its response instead of a second receipt.
 */
class ConnectionException extends ChekitException
{
}
