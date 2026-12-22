<?php

declare(strict_types=1);

namespace Chekit\Service;

use Chekit\Model\Collection;
use Chekit\Model\ChekitObject;
use Chekit\Model\Receipt;

/**
 * Receipts: issue, read, list, cancel, send to the buyer, PDF, SRC copy, returnable lines.
 */
class ReceiptService extends AbstractService
{
    /**
     * Issue a receipt. It is queued for the SRC and comes back "queued"; poll it or listen for
     * receipt.delivered. Money as decimal strings ("12500.00"), quantities with up to 3 places.
     *
     * @param array<string, mixed> $params items, payments, and optionally hdm_id, type, discount,
     *                                     emark_codes, external_id, customer, buyer_tin, cashier_id,
     *                                     language, metadata, prepayment (sales: {amount?, links?:
     *                                     [{receipt_id, amount}]} — earlier prepayment receipts whose
     *                                     balance is taken off what is paid now; 409
     *                                     prepayment_balance_changed when one was used meanwhile)
     * @param array{idempotency_key?: string} $options Pass your own key (e.g. the order id) to make
     *                                                 retries across processes safe too.
     */
    public function create(array $params, array $options = []): Receipt
    {
        return self::expect($this->request('POST', '/v1/receipts', $params, [], $options), Receipt::class);
    }

    public function retrieve(string $id): Receipt
    {
        return self::expect($this->request('GET', '/v1/receipts/' . self::id($id)), Receipt::class);
    }

    /**
     * One page, newest first. Filters: limit, starting_after, ending_before, status, type
     * ("sale" or "prepayment"), has_balance (true: prepayment receipts with balance left), hdm_id,
     * external_id, fiscal_code, created[gte], created[lte].
     *
     * @param array<string, mixed> $params
     */
    public function all(array $params = []): Collection
    {
        return $this->page('/v1/receipts', $params);
    }

    /**
     * Every receipt matching the filters, across all pages.
     *
     * @param array<string, mixed> $params
     * @return \Generator<int, Receipt>
     */
    public function iterate(array $params = []): \Generator
    {
        yield from $this->all($params)->autoPagingIterator();
    }

    /** The receipt as a PDF (raw bytes). Test receipts carry a TEST watermark. */
    public function pdf(string $id): string
    {
        return $this->requestor->raw('GET', '/v1/receipts/' . self::id($id) . '/pdf', [], 'application/pdf');
    }

    /**
     * Ask the SRC to print a copy (printCopy).
     *
     * @param array{idempotency_key?: string} $options
     */
    public function copy(string $id, array $options = []): ChekitObject
    {
        return self::expect($this->request('POST', '/v1/receipts/' . self::id($id) . '/copy', null, [], $options), ChekitObject::class);
    }

    /**
     * Send (or re-send) the receipt to the buyer: an email address, or a phone number in E.164
     * when the SMS or Viber add-on is active (else PaymentRequiredException, addon_required).
     *
     * @param array{idempotency_key?: string} $options
     */
    public function send(string $id, string $to, array $options = []): Receipt
    {
        return self::expect($this->request('POST', '/v1/receipts/' . self::id($id) . '/send', ['to' => $to], [], $options), Receipt::class);
    }

    /**
     * Cancel a receipt the SRC has not seen yet (pending or queued). Afterwards, issue a return
     * instead: a ConflictException with code receipt_not_cancellable says so.
     *
     * @param array{idempotency_key?: string} $options
     */
    public function cancel(string $id, array $options = []): Receipt
    {
        return self::expect($this->request('POST', '/v1/receipts/' . self::id($id) . '/cancel', null, [], $options), Receipt::class);
    }

    /**
     * Per line of a delivered sale: sold, returned, returnable, full_return_only.
     */
    public function returnable(string $id): Collection
    {
        return self::expect($this->request('GET', '/v1/receipts/' . self::id($id) . '/returnable'), Collection::class);
    }
}
