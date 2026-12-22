<?php

declare(strict_types=1);

namespace Chekit\Service;

use Chekit\Model\Collection;
use Chekit\Model\ChekitObject;
use Chekit\Model\Hdm;

/**
 * HDMs, read-only: registration, certificates and departments are managed in the dashboard.
 */
class HdmService extends AbstractService
{
    public function all(): Collection
    {
        return self::expect($this->request('GET', '/v1/hdms'), Collection::class);
    }

    public function retrieve(string $id): Hdm
    {
        return self::expect($this->request('GET', '/v1/hdms/' . self::id($id)), Hdm::class);
    }

    /**
     * Test the HDM's connection to the SRC: {connected, message}.
     *
     * @param array{idempotency_key?: string} $options
     */
    public function check(string $id, array $options = []): ChekitObject
    {
        return self::expect($this->request('POST', '/v1/hdms/' . self::id($id) . '/check', null, [], $options), ChekitObject::class);
    }

    /** The HDM's departments; receipt items name one by its number. */
    public function departments(string $id): Collection
    {
        return self::expect($this->request('GET', '/v1/hdms/' . self::id($id) . '/departments'), Collection::class);
    }
}
