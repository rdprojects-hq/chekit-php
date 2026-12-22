<?php

declare(strict_types=1);

namespace Chekit\Model;

/**
 * GET /v1/me: who this API key is. Use it for a "Test connection" button.
 *
 * @property-read string $mode "live" or "test"
 * @property-read ChekitObject $organization name, tin
 * @property-read ChekitObject $key name, prefix, scopes
 * @property-read ChekitObject $plan name (manual, connect, pro or business), requests_per_minute
 * @property-read Usage $usage
 * @property-read list<Hdm> $hdms Active HDMs in this mode
 */
class Account extends ChekitObject
{
}
