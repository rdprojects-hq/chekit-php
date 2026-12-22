<?php

declare(strict_types=1);

namespace Chekit\Model;

/**
 * Where Chekit sends events (whe_…).
 *
 * @property-read string $id
 * @property-read string $mode An endpoint gets events of its own mode only
 * @property-read string $url
 * @property-read string|null $description
 * @property-read list<string> $events
 * @property-read bool $enabled
 * @property-read string|null $secret whsec_… — only when created or rotated; store it
 * @property-read string|null $previous_secret_expires_at
 * @property-read string $created
 */
class WebhookEndpoint extends ChekitObject
{
}
