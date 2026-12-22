<?php

declare(strict_types=1);

namespace Chekit\Exception;

/** 5xx, after the client's own retries. Safe to retry later with the same Idempotency-Key. */
class ServerException extends ApiException
{
}
