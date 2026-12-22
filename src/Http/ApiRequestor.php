<?php

declare(strict_types=1);

namespace Chekit\Http;

use Chekit\Exception\ApiException;
use Chekit\Exception\ConnectionException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Sends one API call: authentication, JSON, an Idempotency-Key on every POST (the same key on
 * every retry of that call), retries with backoff on 429, 5xx and network errors, and API
 * errors turned into typed exceptions.
 *
 * @internal Use ChekitClient.
 */
final class ApiRequestor
{
    private const RETRYABLE_STATUSES = [429, 500, 502, 503, 504];
    private const MAX_BACKOFF_SECONDS = 8.0;

    /** @var string */
    private $apiKey;

    /** @var string */
    private $baseUrl;

    /** @var ClientInterface */
    private $http;

    /** @var RequestFactoryInterface */
    private $requests;

    /** @var StreamFactoryInterface */
    private $streams;

    /** @var int */
    private $maxRetries;

    /** @var bool */
    private $idempotencyKeys;

    /** @var string */
    private $userAgent;

    /** @var callable(float): void */
    private $sleep;

    /**
     * @param callable(float): void $sleep
     */
    public function __construct(
        string $apiKey,
        string $baseUrl,
        ClientInterface $http,
        RequestFactoryInterface $requests,
        StreamFactoryInterface $streams,
        int $maxRetries,
        bool $idempotencyKeys,
        string $userAgent,
        callable $sleep
    ) {
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->http = $http;
        $this->requests = $requests;
        $this->streams = $streams;
        $this->maxRetries = max(0, $maxRetries);
        $this->idempotencyKeys = $idempotencyKeys;
        $this->userAgent = $userAgent;
        $this->sleep = $sleep;
    }

    /**
     * @param array<string, mixed>|null $body  JSON body; null sends none.
     * @param array<string, mixed>      $query Query string parameters; nulls are left out.
     * @param array{idempotency_key?: string} $options
     *
     * @return array<string, mixed>|null The decoded JSON answer; null for 204.
     */
    public function json(string $method, string $path, ?array $body = null, array $query = [], array $options = []): ?array
    {
        $response = $this->send($method, $path, $body, $query, $options, 'application/json');
        $content = (string) $response->getBody();
        if ($content === '') {
            return null;
        }
        $decoded = json_decode($content, true, 512, JSON_BIGINT_AS_STRING);
        if (!is_array($decoded)) {
            throw new ApiException('The Chekit API answered with something that is not JSON.', $response->getStatusCode(),
                'invalid_response', $response->getHeaderLine('X-Request-Id') ?: null);
        }
        return $decoded;
    }

    /**
     * For non-JSON answers (PDF): the raw body.
     *
     * @param array<string, mixed> $query
     */
    public function raw(string $method, string $path, array $query = [], string $accept = '*/*'): string
    {
        return (string) $this->send($method, $path, null, $query, [], $accept)->getBody();
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, mixed>      $query
     * @param array{idempotency_key?: string} $options
     */
    private function send(string $method, string $path, ?array $body, array $query, array $options, string $accept): ResponseInterface
    {
        $method = strtoupper($method);
        $url = $this->baseUrl . $path;
        $query = array_filter($query, static function ($value): bool {
            return $value !== null;
        });
        // The API reads booleans as true/false; http_build_query would send 1/0.
        $query = array_map(static function ($value) {
            return is_bool($value) ? ($value ? 'true' : 'false') : $value;
        }, $query);
        if ($query !== []) {
            $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        $request = $this->requests->createRequest($method, $url)
            ->withHeader('Authorization', 'Bearer ' . $this->apiKey)
            ->withHeader('Accept', $accept)
            ->withHeader('User-Agent', $this->userAgent);

        if ($body !== null) {
            $json = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody($this->streams->createStream($json));
        }

        // One key per call, reused by every retry of it: a POST that reached the API before the
        // connection dropped is answered from the API's record instead of running twice.
        if ($method === 'POST') {
            $key = $options['idempotency_key'] ?? ($this->idempotencyKeys ? self::uuid4() : null);
            if ($key !== null) {
                $request = $request->withHeader('Idempotency-Key', $key);
            }
        }

        $attempt = 0;
        while (true) {
            try {
                $response = $this->http->sendRequest($request);
            } catch (NetworkExceptionInterface $e) {
                if ($attempt < $this->maxRetries) {
                    ($this->sleep)($this->backoff($attempt++, null));
                    $request->getBody()->rewind();
                    continue;
                }
                throw new ConnectionException('Could not reach the Chekit API: ' . $e->getMessage(), 0, $e);
            } catch (ClientExceptionInterface $e) {
                throw new ConnectionException('The HTTP client failed: ' . $e->getMessage(), 0, $e);
            }

            $status = $response->getStatusCode();
            if ($status < 400) {
                return $response;
            }

            $retryAfter = self::retryAfter($response);
            // Chekit-Should-Retry: false (src_unavailable): the caller decides, so a checkout is never held up.
            $shouldRetry = strtolower($response->getHeaderLine('Chekit-Should-Retry')) !== 'false';
            if ($shouldRetry && in_array($status, self::RETRYABLE_STATUSES, true) && $attempt < $this->maxRetries) {
                ($this->sleep)($this->backoff($attempt++, $retryAfter));
                $request->getBody()->rewind();
                continue;
            }

            $content = (string) $response->getBody();
            $problem = $content === '' ? null : json_decode($content, true);
            throw ApiException::fromResponse($status, is_array($problem) ? $problem : null,
                $response->getHeaderLine('X-Request-Id') ?: null, $retryAfter);
        }
    }

    /** Retry-After when the API sent one, else exponential with jitter: ~0.5 s, 1 s, 2 s … up to 8 s. */
    private function backoff(int $attempt, ?int $retryAfter): float
    {
        if ($retryAfter !== null) {
            return (float) min($retryAfter, 60);
        }
        $base = min(self::MAX_BACKOFF_SECONDS, 0.5 * (2 ** $attempt));
        return $base * (0.75 + mt_rand() / mt_getrandmax() * 0.5);
    }

    private static function retryAfter(ResponseInterface $response): ?int
    {
        $value = trim($response->getHeaderLine('Retry-After'));
        if ($value === '') {
            return null;
        }
        if (ctype_digit($value)) {
            return (int) $value;
        }
        $at = strtotime($value);
        return $at === false ? null : max(0, $at - time());
    }

    /** RFC 4122 version 4. */
    public static function uuid4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
