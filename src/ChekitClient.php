<?php

declare(strict_types=1);

namespace Chekit;

use Chekit\Http\ApiRequestor;
use Chekit\Http\CurlClient;
use Chekit\Model\Account;
use Chekit\Model\ChekitObject;
use Chekit\Model\ObjectFactory;
use Chekit\Model\Usage;
use Chekit\Service\EmarkService;
use Chekit\Service\EventService;
use Chekit\Service\HdmService;
use Chekit\Service\ProductService;
use Chekit\Service\ReceiptService;
use Chekit\Service\ReferenceService;
use Chekit\Service\ReturnService;
use Chekit\Service\WebhookEndpointService;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * The Chekit API client.
 *
 *     $chekit = new ChekitClient('chk_test_…');
 *     $receipt = $chekit->receipts->create([...]);
 *
 * Options:
 * - base_url         Default https://api.chekit.am
 * - http_client      Any PSR-18 client (Guzzle 7, Symfony HttpClient's Psr18Client …); default: built-in cURL client
 * - request_factory  PSR-17 request factory (default nyholm/psr7)
 * - stream_factory   PSR-17 stream factory (default nyholm/psr7)
 * - timeout          Seconds, for the built-in client (default 30)
 * - max_retries      Retries on 429, 5xx and network errors (default 2)
 * - idempotency_keys Add an Idempotency-Key to every POST (default true)
 * - app_info         Your integration, appended to the User-Agent, e.g. "Chekit-WooCommerce/1.0.0"
 * - sleep            callable(float $seconds) used between retries (tests)
 */
final class ChekitClient
{
    public const VERSION = '1.0.0';
    public const DEFAULT_BASE_URL = 'https://api.chekit.am';

    /** @var ReceiptService */
    public $receipts;

    /** @var ReturnService */
    public $returns;

    /** @var HdmService */
    public $hdms;

    /** @var ProductService */
    public $products;

    /** @var WebhookEndpointService */
    public $webhookEndpoints;

    /** @var EventService */
    public $events;

    /** @var ReferenceService */
    public $reference;

    /** @var EmarkService */
    public $emark;

    /** @var ApiRequestor */
    private $requestor;

    /** @var string */
    private $apiKey;

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(string $apiKey, array $options = [])
    {
        $apiKey = trim($apiKey);
        if (strpos($apiKey, 'chk_') !== 0) {
            throw new \InvalidArgumentException('That is not a Chekit API key: keys start with chk_live_ or chk_test_.');
        }
        $unknown = array_diff(array_keys($options), [
            'base_url', 'http_client', 'request_factory', 'stream_factory', 'timeout', 'max_retries',
            'idempotency_keys', 'app_info', 'sleep',
        ]);
        if ($unknown !== []) {
            throw new \InvalidArgumentException('Unknown option(s): ' . implode(', ', $unknown) . '.');
        }

        $factory = new Psr17Factory();
        $http = $options['http_client'] ?? new CurlClient((float) ($options['timeout'] ?? 30.0));
        if (!$http instanceof ClientInterface) {
            throw new \InvalidArgumentException('http_client must implement Psr\Http\Client\ClientInterface (PSR-18).');
        }
        $requests = $options['request_factory'] ?? $factory;
        $streams = $options['stream_factory'] ?? $factory;
        if (!$requests instanceof RequestFactoryInterface || !$streams instanceof StreamFactoryInterface) {
            throw new \InvalidArgumentException('request_factory and stream_factory must be PSR-17 factories.');
        }
        $sleep = $options['sleep'] ?? static function (float $seconds): void {
            usleep((int) ($seconds * 1000000));
        };

        $userAgent = 'chekit-php/' . self::VERSION . ' PHP/' . PHP_VERSION;
        if (!empty($options['app_info'])) {
            $userAgent .= ' ' . $options['app_info'];
        }

        $this->apiKey = $apiKey;
        $this->requestor = new ApiRequestor(
            $apiKey,
            (string) ($options['base_url'] ?? self::DEFAULT_BASE_URL),
            $http,
            $requests,
            $streams,
            (int) ($options['max_retries'] ?? 2),
            (bool) ($options['idempotency_keys'] ?? true),
            $userAgent,
            $sleep
        );

        $this->receipts = new ReceiptService($this->requestor);
        $this->returns = new ReturnService($this->requestor);
        $this->hdms = new HdmService($this->requestor);
        $this->products = new ProductService($this->requestor);
        $this->webhookEndpoints = new WebhookEndpointService($this->requestor);
        $this->events = new EventService($this->requestor);
        $this->reference = new ReferenceService($this->requestor);
        $this->emark = new EmarkService($this->requestor);
    }

    /** "live" or "test", from the key's prefix. */
    public function mode(): string
    {
        return strpos($this->apiKey, 'chk_test_') === 0 ? 'test' : 'live';
    }

    /**
     * Who this key is: organization, mode, scopes, plan, this month's usage, active HDMs.
     * The right call for a "Test connection" button.
     */
    public function me(): Account
    {
        $me = ObjectFactory::convert($this->requestor->json('GET', '/v1/me'));
        if (!$me instanceof Account) {
            throw new \UnexpectedValueException('Unexpected answer from GET /v1/me.');
        }
        return $me;
    }

    /** Usage for a month ("2026-10"); this month by default. */
    public function usage(?string $period = null): Usage
    {
        $usage = ObjectFactory::convert($this->requestor->json('GET', '/v1/usage', null, ['period' => $period]));
        if (!$usage instanceof Usage) {
            throw new \UnexpectedValueException('Unexpected answer from GET /v1/usage.');
        }
        return $usage;
    }

    /** API and queue status; works without a valid key. */
    public function health(): ChekitObject
    {
        return ChekitObject::from($this->requestor->json('GET', '/v1/health') ?? []);
    }
}
