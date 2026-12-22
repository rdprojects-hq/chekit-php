<?php

declare(strict_types=1);

namespace Chekit\Exception;

/**
 * 409: the request conflicts with the object's state, e.g. duplicate_external_id (the existing
 * object is in getExistingId()) or receipt_not_cancellable.
 */
class ConflictException extends ApiException
{
    /** For duplicate_external_id: the id of the object that already has this external_id. */
    public function getExistingId(): ?string
    {
        $problem = $this->getProblem();
        return isset($problem['existing_id']) ? (string) $problem['existing_id'] : null;
    }
}
