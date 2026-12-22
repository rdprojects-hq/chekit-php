<?php

declare(strict_types=1);

namespace Chekit\Service;

use Chekit\Http\ApiRequestor;
use Chekit\Model\Collection;
use Chekit\Model\ChekitObject;
use Chekit\Model\ObjectFactory;

/**
 * @internal
 */
abstract class AbstractService
{
    /** @var ApiRequestor */
    protected $requestor;

    public function __construct(ApiRequestor $requestor)
    {
        $this->requestor = $requestor;
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, mixed> $query
     * @param array{idempotency_key?: string} $options
     * @return mixed The converted object; null for 204
     */
    protected function request(string $method, string $path, ?array $body = null, array $query = [], array $options = [])
    {
        $json = $this->requestor->json($method, $path, $body, $query, $options);
        return $json === null ? null : ObjectFactory::convert($json);
    }

    /**
     * A list page that knows how to fetch its following pages.
     *
     * @param array<string, mixed> $params
     */
    protected function page(string $path, array $params): Collection
    {
        $fetch = function (array $query) use ($path): Collection {
            $page = $this->request('GET', $path, null, $query);
            if (!$page instanceof Collection) {
                throw new \UnexpectedValueException('Expected a list from ' . $path . '.');
            }
            return $page;
        };
        return $fetch($params)->withPaging($fetch, $params);
    }

    /** "rcp_…" goes into a URL path as is; anything else is encoded. */
    protected static function id(string $id): string
    {
        if ($id === '') {
            throw new \InvalidArgumentException('An id is required.');
        }
        return rawurlencode($id);
    }

    /**
     * @param mixed $value
     */
    protected static function expect($value, string $class): ChekitObject
    {
        if (!$value instanceof $class) {
            throw new \UnexpectedValueException('Unexpected answer from the Chekit API: expected ' . $class . '.');
        }
        return $value;
    }
}
