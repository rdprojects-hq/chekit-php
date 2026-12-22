<?php

declare(strict_types=1);

namespace Chekit\Model;

/**
 * A department of an HDM. Receipt items name it by $number.
 *
 * @property-read int $number The SRC department number
 * @property-read string $name
 * @property-read string $tax_regime "vat_taxable", "vat_exempt", "turnover_tax" or "micro"
 * @property-read bool $active
 */
class Department extends ChekitObject
{
}
