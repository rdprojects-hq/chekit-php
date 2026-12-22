<?php

declare(strict_types=1);

namespace Chekit\Service;

use Chekit\Model\Collection;
use Chekit\Model\Product;

/**
 * The product catalog. Live writes need the Connect plan or above; test mode works on every plan.
 */
class ProductService extends AbstractService
{
    /** The most products one bulkUpsert call takes. */
    public const MAX_BULK = 500;

    /**
     * @param array<string, mixed> $params code, name, adg_code, unit, price, department, and
     *                                     optionally external_id, requires_emark, barcode, gtin
     * @param array{idempotency_key?: string} $options
     */
    public function create(array $params, array $options = []): Product
    {
        return self::expect($this->request('POST', '/v1/products', $params, [], $options), Product::class);
    }

    public function retrieve(string $id): Product
    {
        return self::expect($this->request('GET', '/v1/products/' . self::id($id)), Product::class);
    }

    /**
     * Change only the fields you pass.
     *
     * @param array<string, mixed> $params
     */
    public function update(string $id, array $params): Product
    {
        return self::expect($this->request('PATCH', '/v1/products/' . self::id($id), $params), Product::class);
    }

    /** Archive the product (soft delete): its code is freed, past receipts keep their lines. */
    public function delete(string $id): void
    {
        $this->request('DELETE', '/v1/products/' . self::id($id));
    }

    /**
     * @param array<string, mixed> $params limit, starting_after, ending_before, external_id, code, include_archived
     */
    public function all(array $params = []): Collection
    {
        if (isset($params['include_archived']) && is_bool($params['include_archived'])) {
            $params['include_archived'] = $params['include_archived'] ? 'true' : 'false';
        }
        return $this->page('/v1/products', $params);
    }

    /**
     * @param array<string, mixed> $params
     * @return \Generator<int, Product>
     */
    public function iterate(array $params = []): \Generator
    {
        yield from $this->all($params)->autoPagingIterator();
    }

    /**
     * Create or update up to 500 products keyed by external_id. Each item gets its own result
     * ({external_id, id, result: created|updated|error, errors}); one bad item never stops the others.
     *
     * @param list<array<string, mixed>> $items
     * @param array{idempotency_key?: string} $options
     */
    public function bulkUpsert(array $items, array $options = []): Collection
    {
        if (count($items) > self::MAX_BULK) {
            throw new \InvalidArgumentException('bulkUpsert takes at most ' . self::MAX_BULK . ' items; send them in chunks.');
        }
        return self::expect($this->request('POST', '/v1/products/bulk-upsert', ['items' => array_values($items)], [], $options), Collection::class);
    }
}
