<?php

declare(strict_types=1);

namespace Chekit\Exception;

/**
 * 409 idempotency_conflict (the key was used with a different request) or
 * idempotency_in_progress (the first request with this key is still running).
 */
class IdempotencyException extends ConflictException
{
}
