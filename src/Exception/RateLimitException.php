<?php

declare(strict_types=1);

namespace Chekit\Exception;

/** 429: too many requests, after the client's own retries. */
class RateLimitException extends ApiException
{
    /** @var int|null */
    private $retryAfter;

    /**
     * @param array<string, mixed> $problem
     */
    public function __construct(string $message, int $httpStatus, string $errorCode, ?string $requestId, array $problem = [], ?int $retryAfter = null)
    {
        parent::__construct($message, $httpStatus, $errorCode, $requestId, $problem);
        $this->retryAfter = $retryAfter;
    }

    /** Seconds to wait before trying again (the Retry-After header). */
    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }
}
