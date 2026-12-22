# Chekit PHP SDK

The official PHP client for the [Chekit API](https://docs.chekit.am). It issues Armenian fiscal receipts (ՀԴՄ) through Chekit.

- PHP 7.4 – 8.3, no framework required.
- Any PSR-18 HTTP client works (Guzzle, Symfony). The built-in cURL client is the default.
- Typed objects, typed exceptions, automatic idempotency keys, retries with backoff, and auto-pagination.
- Webhook signature verification.

## Install

```bash
composer require chekit/chekit-php
```

## Quickstart

Create a key in **Settings → API keys**. A `chk_test_…` key talks to your sandbox HDM: receipts come back with `TEST-` fiscal codes and never reach the SRC.

```php
use Chekit\ChekitClient;

$chekit = new ChekitClient(getenv('CHEKIT_API_KEY'));

$receipt = $chekit->receipts->create([
    'external_id' => 'order-1001',          // your reference; unique per mode
    'items' => [[
        'name' => 'Սուրճ',
        'code' => 'COFFEE-1',
        'adg_code' => '0901',
        'department' => 1,                   // the SRC department number
        'quantity' => '2.000',
        'unit' => 'հատ',
        'price' => '1200.00',
    ]],
    'payments' => ['card' => '2400.00'],
    'customer' => ['email' => 'buyer@example.com'],
]);

echo $receipt->id;      // rcp_…
echo $receipt->status;  // "queued": the SRC answers asynchronously
```

Receipts are accepted with `202` and sent to the SRC in the background. Use a webhook (below) or `retrieve` to learn the fiscal code:

```php
$receipt = $chekit->receipts->retrieve($receipt->id);
if ($receipt->isDelivered()) {
    echo $receipt->fiscal->fiscal_code;
}
```

`hdm_id` can be left out when the organization has exactly one active HDM in that mode.

## Money is a string

Amounts are decimal strings with 2 places (`"12500.00"`) and quantities have 3 (`"1.250"`). The API refuses extra places rather than rounding them. Format with `number_format($amount, 2, '.', '')` and never send floats.

## Resources

| Service | Methods |
|---|---|
| `$chekit->receipts` | `create`, `retrieve`, `all`, `iterate`, `pdf`, `copy`, `send`, `cancel`, `returnable` |
| `$chekit->returns` | `create`, `retrieve`, `all`, `iterate` |
| `$chekit->hdms` | `all`, `retrieve`, `check`, `departments` |
| `$chekit->products` | `create`, `retrieve`, `update`, `delete`, `all`, `iterate`, `bulkUpsert` |
| `$chekit->webhookEndpoints` | `create`, `retrieve`, `update`, `delete`, `all`, `rotateSecret`, `test` |
| `$chekit->events` | `all`, `iterate`, `retrieve`, `redeliver` |
| `$chekit->reference` | `adgCodes`, `units`, `taxRegimes` |
| `$chekit->emark` | `validate` |
| `$chekit` | `me`, `usage`, `health`, `mode` |

Every object reads as properties or array keys (`$receipt->total`, `$receipt['total']`). Fields added to the API later are readable as soon as the server sends them. `toArray()` returns the raw response.

```php
$pdf = $chekit->receipts->pdf('rcp_…');           // raw PDF bytes
$chekit->receipts->send('rcp_…', 'buyer@example.com');

$return = $chekit->returns->create([
    'receipt' => 'rcp_…',
    'items' => [['code' => 'COFFEE-1', 'quantity' => '1.000']],
    'refund_method' => 'card',             // refund what the buyer paid for these goods
]);
// Or give the amounts yourself: 'refund' => ['card' => '1200.00'] (must match exactly).
```

## Pagination

`all()` returns a single page. `iterate()` walks every page lazily with the same filters:

```php
foreach ($chekit->receipts->iterate(['status' => 'delivered', 'created[gte]' => '2026-10-01T00:00:00Z']) as $receipt) {
    // …
}

$page = $chekit->receipts->all(['limit' => 100]);
$page->items();
$page->hasMore();
```

## Errors

Every API error is an `ApiException` subclass that carries the response's problem details:

| HTTP | Exception |
|---|---|
| 400, 422 | `InvalidRequestException` (field errors in `getErrors()`) |
| 401 | `AuthenticationException` |
| 402 | `PaymentRequiredException` (plan or add-on) |
| 403 | `PermissionException` (`insufficient_scope`) |
| 404 | `NotFoundException` |
| 409 | `ConflictException` (`getExistingId()` for `duplicate_external_id`); `IdempotencyException` for `idempotency_*` |
| 429 | `RateLimitException` (`getRetryAfter()`) |
| 5xx | `ServerException` |
| no answer | `ConnectionException` |

```php
use Chekit\Exception\ApiException;
use Chekit\Exception\ConflictException;

try {
    $chekit->receipts->create($params);
} catch (ConflictException $e) {
    $existing = $chekit->receipts->retrieve($e->getExistingId());   // already issued for this order
} catch (ApiException $e) {
    error_log(sprintf('%s (%s) request %s', $e->getMessage(), $e->getErrorCode(), $e->getRequestId()));
}
```

When the SRC itself rejected a receipt, `getSrcCode()` and `getSrcMessage()` return its code. Quote `getRequestId()` when you contact support.

## Retries and idempotency

Every POST carries an `Idempotency-Key`. Requests that fail with 429, 500, 502, 503, 504 or a network error are retried (2 times by default) with the **same** key, so a retry never issues a second receipt. The client honours `Retry-After` and otherwise backs off exponentially with jitter.

To make a retry safe across processes too (a queue worker that crashed mid-request, say), pass your own key:

```php
$chekit->receipts->create($params, ['idempotency_key' => 'order-1001-receipt']);
```

## Webhooks

Read the raw body before any framework parses it, then verify:

```php
use Chekit\Exception\SignatureVerificationException;
use Chekit\Model\Event;
use Chekit\Webhook;

$payload = file_get_contents('php://input');
$header = $_SERVER['HTTP_X_CHEKIT_SIGNATURE'] ?? '';

try {
    $event = Webhook::constructEvent($payload, $header, getenv('CHEKIT_WEBHOOK_SECRET'));
} catch (SignatureVerificationException $e) {
    http_response_code(400);
    exit;
}

if ($event->type === Event::TYPE_RECEIPT_DELIVERED) {
    $receipt = $event->object();   // a Receipt
    // mark the order fiscalized with $receipt->fiscal->fiscal_code
}
http_response_code(200);
```

Signatures older than 5 minutes are rejected (pass a different tolerance as the 4th argument). While a secret is being rotated, pass both: `[$newSecret, $oldSecret]`. Delivery is at least once, so de-duplicate by `$event->id`.

## Configuration

```php
$chekit = new ChekitClient($key, [
    'base_url' => 'https://api.chekit.am',
    'timeout' => 30,                     // seconds, built-in client only
    'max_retries' => 2,
    'idempotency_keys' => true,          // automatic keys on POST
    'app_info' => 'MyShop/2.1',          // appended to the User-Agent
    'http_client' => $psr18Client,       // e.g. new \GuzzleHttp\Client()
    'request_factory' => $psr17Factory,  // optional; nyholm/psr7 by default
    'stream_factory' => $psr17Factory,
]);
```

With Guzzle 7: `new ChekitClient($key, ['http_client' => new \GuzzleHttp\Client(['timeout' => 30])])`. Guzzle's own retry middleware should stay off, because the SDK already retries.

## License

MIT

## About this repository

This is a published copy of the source. Please open an issue for bugs and ideas; accepted changes appear here with the next release.
