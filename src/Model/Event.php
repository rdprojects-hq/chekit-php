<?php

declare(strict_types=1);

namespace Chekit\Model;

/**
 * Something that happened (evt_…), as webhooks deliver it and GET /v1/events returns it.
 * Delivery is at least once: de-duplicate by $id.
 *
 * @property-read string $id
 * @property-read string $type e.g. "receipt.delivered"; see the TYPE_* constants
 * @property-read string $created
 * @property-read string $mode
 * @property-read string $api_version
 * @property-read ChekitObject $data $data->object is the receipt, return, HDM… when the event happened
 */
class Event extends ChekitObject
{
    public const TYPE_RECEIPT_DELIVERED = 'receipt.delivered';
    public const TYPE_RECEIPT_FAILED = 'receipt.failed';
    public const TYPE_RECEIPT_DEAD_LETTERED = 'receipt.dead_lettered';
    public const TYPE_RECEIPT_CANCELLED = 'receipt.cancelled';
    public const TYPE_RETURN_DELIVERED = 'return.delivered';
    public const TYPE_RETURN_FAILED = 'return.failed';
    public const TYPE_HDM_CERT_EXPIRING = 'hdm.cert_expiring';
    public const TYPE_HDM_CONNECTION_LOST = 'hdm.connection_lost';
    public const TYPE_HDM_CONNECTION_RESTORED = 'hdm.connection_restored';
    public const TYPE_BILLING_THRESHOLD = 'billing.threshold';
    public const TYPE_PING = 'ping';

    /**
     * The object the event is about: Receipt, ReturnReceipt, Hdm, or a plain object.
     *
     * @return ChekitObject|null
     */
    public function object()
    {
        $data = $this->data;
        return $data instanceof ChekitObject ? $data->object : null;
    }
}
