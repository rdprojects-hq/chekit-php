<?php

declare(strict_types=1);

namespace Chekit\Service;

use Chekit\Model\Collection;
use Chekit\Model\ReturnReceipt;

/**
 * Returns of delivered sales, full or partial.
 */
class ReturnService extends AbstractService
{
    /**
     * @param array<string, mixed> $params receipt (rcp_…), items [{code, quantity}],
     *                                     refund {cash, card}, and optionally external_id, cashier_id
     * @param array{idempotency_key?: string} $options
     */
    public function create(array $params, array $options = []): ReturnReceipt
    {
        return self::expect($this->request('POST', '/v1/returns', $params, [], $options), ReturnReceipt::class);
    }

    public function retrieve(string $id): ReturnReceipt
    {
        return self::expect($this->request('GET', '/v1/returns/' . self::id($id)), ReturnReceipt::class);
    }

    /**
     * @param array<string, mixed> $params Same filters as receipts.
     */
    public function all(array $params = []): Collection
    {
        return $this->page('/v1/returns', $params);
    }

    /**
     * @param array<string, mixed> $params
     * @return \Generator<int, ReturnReceipt>
     */
    public function iterate(array $params = []): \Generator
    {
        yield from $this->all($params)->autoPagingIterator();
    }
}
