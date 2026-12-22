<?php

declare(strict_types=1);

namespace Chekit\Http;

use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;

/**
 * The request never got an HTTP answer (DNS, connect, TLS, timeout).
 */
final class NetworkException extends \RuntimeException implements NetworkExceptionInterface
{
    /** @var RequestInterface */
    private $request;

    public function __construct(RequestInterface $request, string $message)
    {
        parent::__construct($message);
        $this->request = $request;
    }

    public function getRequest(): RequestInterface
    {
        return $this->request;
    }
}
