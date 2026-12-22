<?php

declare(strict_types=1);

namespace Chekit\Model;

/**
 * An HDM, the SRC's electronic cash register (hdm_…). Read-only in the API: registration,
 * certificates and departments are managed in the dashboard.
 *
 * @property-read string $id
 * @property-read string $mode "live" or "test" (the sandbox HDM)
 * @property-read string $name
 * @property-read string|null $crn
 * @property-read string|null $address
 * @property-read string $status "pending", "active", "suspended" or "deactivated"
 * @property-read string|null $certificate_expires_at
 * @property-read ChekitObject|null $last_health_check ok, at
 * @property-read string|null $activated_at
 * @property-read string $created
 */
class Hdm extends ChekitObject
{
    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
