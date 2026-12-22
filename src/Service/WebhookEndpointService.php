<?php

declare(strict_types=1);

namespace Chekit\Service;

use Chekit\Model\Collection;
use Chekit\Model\ChekitObject;
use Chekit\Model\WebhookEndpoint;

/**
 * Where events are sent. Live endpoints need the Connect plan or above; test mode works on every plan.
 */
class WebhookEndpointService extends AbstractService
{
    /**
     * The answer carries the signing secret ($endpoint->secret) — the only time it is shown.
     *
     * @param array<string, mixed> $params url (public https://), events, and optionally description
     * @param array{idempotency_key?: string} $options
     */
    public function create(array $params, array $options = []): WebhookEndpoint
    {
        return self::expect($this->request('POST', '/v1/webhook-endpoints', $params, [], $options), WebhookEndpoint::class);
    }

    public function retrieve(string $id): WebhookEndpoint
    {
        return self::expect($this->request('GET', '/v1/webhook-endpoints/' . self::id($id)), WebhookEndpoint::class);
    }

    /**
     * @param array<string, mixed> $params url, events, description, enabled
     */
    public function update(string $id, array $params): WebhookEndpoint
    {
        return self::expect($this->request('PATCH', '/v1/webhook-endpoints/' . self::id($id), $params), WebhookEndpoint::class);
    }

    public function delete(string $id): void
    {
        $this->request('DELETE', '/v1/webhook-endpoints/' . self::id($id));
    }

    public function all(): Collection
    {
        return self::expect($this->request('GET', '/v1/webhook-endpoints'), Collection::class);
    }

    /**
     * New secret now; for 24 hours every webhook is signed with the old and the new one.
     *
     * @param array{idempotency_key?: string} $options
     */
    public function rotateSecret(string $id, array $options = []): WebhookEndpoint
    {
        return self::expect($this->request('POST', '/v1/webhook-endpoints/' . self::id($id) . '/rotate-secret', null, [], $options), WebhookEndpoint::class);
    }

    /**
     * Send a signed ping and wait for the first attempt: {event, delivered, status_code, duration_ms, error}.
     *
     * @param array{idempotency_key?: string} $options
     */
    public function test(string $id, array $options = []): ChekitObject
    {
        return self::expect($this->request('POST', '/v1/webhook-endpoints/' . self::id($id) . '/test', null, [], $options), ChekitObject::class);
    }
}
