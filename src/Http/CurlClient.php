<?php

declare(strict_types=1);

namespace Chekit\Http;

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * A small PSR-18 client on ext-curl, used when you do not pass your own. Enough for the Chekit
 * API and nothing more: no redirects (the API never redirects), no cookies, TLS verified.
 */
final class CurlClient implements ClientInterface
{
    /** @var float */
    private $timeout;

    /** @var float */
    private $connectTimeout;

    /** @var ResponseFactoryInterface */
    private $responses;

    public function __construct(float $timeout = 30.0, float $connectTimeout = 10.0, ?ResponseFactoryInterface $responses = null)
    {
        if (!\extension_loaded('curl')) {
            throw new \LogicException('The built-in HTTP client needs ext-curl. Install it, or pass a PSR-18 client as the http_client option.');
        }
        $this->timeout = $timeout;
        $this->connectTimeout = $connectTimeout;
        $this->responses = $responses ?? new Psr17Factory();
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $handle = curl_init();
        $headers = [];
        foreach ($request->getHeaders() as $name => $values) {
            foreach ($values as $value) {
                $headers[] = $name . ': ' . $value;
            }
        }
        // cURL adds "Expect: 100-continue" to larger bodies; the API does not need the round trip.
        $headers[] = 'Expect:';

        $responseHeaders = [];
        $options = [
            CURLOPT_URL => (string) $request->getUri(),
            CURLOPT_CUSTOMREQUEST => $request->getMethod(),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_TIMEOUT_MS => (int) ($this->timeout * 1000),
            CURLOPT_CONNECTTIMEOUT_MS => (int) ($this->connectTimeout * 1000),
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$responseHeaders): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $responseHeaders[] = [trim($parts[0]), trim($parts[1])];
                } elseif (stripos($line, 'HTTP/') === 0) {
                    $responseHeaders = []; // a new status line: keep only the final response's headers
                }
                return strlen($line);
            },
        ];
        $body = (string) $request->getBody();
        if ($body !== '') {
            $options[CURLOPT_POSTFIELDS] = $body;
        } elseif ($request->getMethod() === 'HEAD') {
            $options[CURLOPT_NOBODY] = true;
        }
        curl_setopt_array($handle, $options);

        $content = curl_exec($handle);
        if ($content === false) {
            $message = curl_error($handle);
            $errno = curl_errno($handle);
            curl_close($handle);
            throw new NetworkException($request, sprintf('cURL error %d: %s', $errno, $message));
        }
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);

        $response = $this->responses->createResponse($status);
        foreach ($responseHeaders as [$name, $value]) {
            $response = $response->withAddedHeader($name, $value);
        }
        $response->getBody()->write((string) $content);
        $response->getBody()->rewind();
        return $response;
    }
}
