<?php

declare(strict_types=1);

namespace Chekit\Service;

use Chekit\Model\Collection;

/**
 * eMark (DataMatrix marking code) checks before a sale. Until verification with the SRC is
 * switched on, the API answers 501 not_available_yet (a ServerException); codes sent with a
 * receipt are still checked when it is issued.
 */
class EmarkService extends AbstractService
{
    /**
     * Format check of up to 50 scanned codes: {valid, masked, gtin, kind} each. Full codes are never echoed.
     *
     * @param list<string> $codes
     * @param array{idempotency_key?: string} $options
     */
    public function validate(array $codes, array $options = []): Collection
    {
        return self::expect($this->request('POST', '/v1/emark/validate', ['codes' => array_values($codes)], [], $options), Collection::class);
    }
}
