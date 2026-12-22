<?php

declare(strict_types=1);

namespace Chekit\Exception;

/**
 * The API answered with an error (an RFC 9457 problem+json body).
 *
 * getErrorCode() is the stable code to branch on (for example "duplicate_external_id");
 * getRequestId() is what to quote to support. The full problem is in getProblem().
 */
class ApiException extends ChekitException
{
    /** @var int */
    private $httpStatus;

    /** @var string */
    private $errorCode;

    /** @var string|null */
    private $requestId;

    /** @var array<string, mixed> */
    private $problem;

    /**
     * @param array<string, mixed> $problem
     */
    public function __construct(string $message, int $httpStatus, string $errorCode, ?string $requestId, array $problem = [])
    {
        parent::__construct($message, $httpStatus);
        $this->httpStatus = $httpStatus;
        $this->errorCode = $errorCode;
        $this->requestId = $requestId;
        $this->problem = $problem;
    }

    /**
     * Builds the exception class that matches the HTTP status and error code.
     *
     * @param array<string, mixed>|null $problem Decoded body, when it was JSON.
     */
    public static function fromResponse(int $status, ?array $problem, ?string $requestIdHeader, ?int $retryAfter = null): self
    {
        $problem = $problem ?? [];
        $code = isset($problem['code']) && is_string($problem['code']) ? $problem['code'] : 'http_' . $status;
        $requestId = isset($problem['request_id']) && is_string($problem['request_id']) ? $problem['request_id'] : $requestIdHeader;
        $message = self::messageOf($problem, $status);

        switch (true) {
            case $status === 401:
                return new AuthenticationException($message, $status, $code, $requestId, $problem);
            case $status === 402:
                return new PaymentRequiredException($message, $status, $code, $requestId, $problem);
            case $status === 403:
                return new PermissionException($message, $status, $code, $requestId, $problem);
            case $status === 404:
                return new NotFoundException($message, $status, $code, $requestId, $problem);
            case $status === 409 && strpos($code, 'idempotency_') === 0:
                return new IdempotencyException($message, $status, $code, $requestId, $problem);
            case $status === 409:
                return new ConflictException($message, $status, $code, $requestId, $problem);
            case $status === 429:
                return new RateLimitException($message, $status, $code, $requestId, $problem, $retryAfter);
            case $status >= 500:
                return new ServerException($message, $status, $code, $requestId, $problem);
            default:
                return new InvalidRequestException($message, $status, $code, $requestId, $problem);
        }
    }

    /** HTTP status of the response. */
    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    /** Stable error code, e.g. "validation_error", "src_paid_amount_less_than_total". */
    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    /** The request's X-Request-Id: quote it to support. */
    public function getRequestId(): ?string
    {
        return $this->requestId;
    }

    /** Link to this error's explanation in the docs. */
    public function getDocsUrl(): ?string
    {
        return isset($this->problem['docs_url']) ? (string) $this->problem['docs_url'] : null;
    }

    /**
     * Field-level problems of a validation error.
     *
     * @return list<array{field: string, code: string, message: string}>
     */
    public function getErrors(): array
    {
        return isset($this->problem['errors']) && is_array($this->problem['errors']) ? $this->problem['errors'] : [];
    }

    /** The SRC's own error code, when the SRC refused something. */
    public function getSrcCode(): ?int
    {
        return isset($this->problem['src_code']) ? (int) $this->problem['src_code'] : null;
    }

    public function getSrcMessage(): ?string
    {
        return isset($this->problem['src_message']) ? (string) $this->problem['src_message'] : null;
    }

    /**
     * The whole problem+json body, including error-specific members such as existing_id.
     *
     * @return array<string, mixed>
     */
    public function getProblem(): array
    {
        return $this->problem;
    }

    /**
     * @param array<string, mixed> $problem
     */
    private static function messageOf(array $problem, int $status): string
    {
        foreach (['detail', 'title'] as $field) {
            if (isset($problem[$field]) && is_string($problem[$field]) && $problem[$field] !== '') {
                return $problem[$field];
            }
        }
        return 'The Chekit API answered HTTP ' . $status . '.';
    }
}
