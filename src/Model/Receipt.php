<?php

declare(strict_types=1);

namespace Chekit\Model;

/**
 * A sale or prepayment receipt (rcp_…). Created "queued"; the SRC answer moves it to
 * "delivered", "failed", "emark_rejected", "dead_lettered" or "unknown".
 *
 * @property-read string $id
 * @property-read string $object "receipt" (or "return" on ReturnReceipt)
 * @property-read string $mode "live" or "test"
 * @property-read string $type "sale", "prepayment" or "return"
 * @property-read string $status One of the STATUS_* constants
 * @property-read string|null $external_id Your own reference, e.g. "woo:1:1001"
 * @property-read string $hdm_id
 * @property-read string|null $receipt On a return: the sale it refunds (rcp_…)
 * @property-read string $total Decimal string, 2 places
 * @property-read string $currency "AMD"
 * @property-read ChekitObject $payments cash, card, prepayment, partial — decimal strings
 * @property-read list<ChekitObject> $items name, code, adg_code, department, quantity, unit, price, discount, total, product_id
 * @property-read ChekitObject|null $metadata Your key/value pairs
 * @property-read ChekitObject|null $fiscal receipt_number, fiscal_code, serial_number — set once delivered
 * @property-read string|null $public_url chekit.am/r/{fiscal_code}, the QR target
 * @property-read ChekitObject|null $last_error code, message, src_code, src_message, docs_url
 * @property-read string $created ISO 8601 UTC
 * @property-read string|null $submitted_at
 * @property-read string|null $confirmed_at
 * @property-read ChekitObject|null $prepayment On a sale that used an earlier prepayment: amount, links (receipt_id, amount)
 * @property-read ChekitObject|null $prepayment_usage On a prepayment receipt: paid, used, balance — decimal strings
 */
class Receipt extends ChekitObject
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_QUEUED = 'queued';
    public const STATUS_DELIVERING = 'delivering';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_FAILED = 'failed';
    public const STATUS_DEAD_LETTERED = 'dead_lettered';
    public const STATUS_CANCELLED = 'cancelled';
    /** Sent to the SRC, but no answer came back. Never resent automatically: resolve it in the dashboard. */
    public const STATUS_UNKNOWN = 'unknown';
    public const STATUS_EMARK_REJECTED = 'emark_rejected';

    /** The SRC issued it. */
    public function isDelivered(): bool
    {
        return $this->status === self::STATUS_DELIVERED;
    }

    /** Still on its way: poll again, or wait for the webhook. */
    public function isPending(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_QUEUED, self::STATUS_DELIVERING], true);
    }

    /** It will not change on its own any more. */
    public function isSettled(): bool
    {
        return !$this->isPending();
    }
}
