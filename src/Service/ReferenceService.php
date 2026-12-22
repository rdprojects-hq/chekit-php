<?php

declare(strict_types=1);

namespace Chekit\Service;

use Chekit\Model\Collection;

/**
 * Reference data for mapping screens: ADG classifier codes, units, tax regimes.
 */
class ReferenceService extends AbstractService
{
    /** Up to 50 ADG codes whose code starts with, or description contains, $search. */
    public function adgCodes(?string $search = null): Collection
    {
        return self::expect($this->request('GET', '/v1/reference/adg-codes', null, ['search' => $search]), Collection::class);
    }

    /** Standard units ("հատ", "կգ" …) and the spellings mapped to each ("pcs", "kg" …). */
    public function units(): Collection
    {
        return self::expect($this->request('GET', '/v1/reference/units'), Collection::class);
    }

    public function taxRegimes(): Collection
    {
        return self::expect($this->request('GET', '/v1/reference/tax-regimes'), Collection::class);
    }
}
