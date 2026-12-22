<?php

declare(strict_types=1);

namespace Chekit\Model;

/**
 * A catalog product (prd_…), checked against the SRC's rules when saved.
 *
 * @property-read string $id
 * @property-read string $mode
 * @property-read string|null $external_id Your store's product id (catalog sync key)
 * @property-read string $code
 * @property-read string $name Up to 50 characters, as printed on the receipt
 * @property-read string $adg_code
 * @property-read string $unit
 * @property-read string $price Decimal string
 * @property-read int|null $department
 * @property-read bool $requires_emark
 * @property-read string|null $barcode
 * @property-read string|null $gtin
 * @property-read bool $archived
 * @property-read string $validation "valid" or "needs_attention"
 * @property-read string $created
 * @property-read string $updated
 */
class Product extends ChekitObject
{
}
