<?php

declare(strict_types=1);

namespace Chekit\Model;

/**
 * Counts for one calendar month, in the key's mode.
 *
 * @property-read string $period "2026-10"
 * @property-read string $period_start
 * @property-read string $period_end
 * @property-read int $receipts
 * @property-read int $returns
 * @property-read int $sms
 * @property-read int $viber
 */
class Usage extends ChekitObject
{
}
