<?php

declare(strict_types=1);

namespace Chekit\Service;

use Chekit\Model\Collection;
use Chekit\Model\Event;

/**
 * Events: the same envelopes webhooks receive. Use them to catch up after downtime.
 */
class EventService extends AbstractService
{
    /**
     * @param array<string, mixed> $params limit, starting_after, ending_before, type, created[gte], created[lte]
     */
    public function all(array $params = []): Collection
    {
        return $this->page('/v1/events', $params);
    }

    /**
     * @param array<string, mixed> $params
     * @return \Generator<int, Event>
     */
    public function iterate(array $params = []): \Generator
    {
        yield from $this->all($params)->autoPagingIterator();
    }

    public function retrieve(string $id): Event
    {
        return self::expect($this->request('GET', '/v1/events/' . self::id($id)), Event::class);
    }

    /**
     * Queue the event again: to one endpoint (whe_…), or to every enabled endpoint subscribed to
     * its type. Returns how many deliveries were queued.
     *
     * @param array{idempotency_key?: string} $options
     */
    public function redeliver(string $id, ?string $webhookEndpoint = null, array $options = []): int
    {
        $body = $webhookEndpoint === null ? null : ['webhook_endpoint' => $webhookEndpoint];
        $result = $this->request('POST', '/v1/events/' . self::id($id) . '/redeliver', $body, [], $options);
        return (int) $result->queued;
    }
}
