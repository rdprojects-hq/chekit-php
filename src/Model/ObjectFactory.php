<?php

declare(strict_types=1);

namespace Chekit\Model;

/**
 * Turns decoded JSON into SDK objects: by the "object" field where there is one (receipt,
 * return, hdm, …), plain ChekitObject for other JSON objects, arrays stay arrays.
 *
 * @internal
 */
final class ObjectFactory
{
    /** @var array<string, class-string<ChekitObject>> */
    private const TYPES = [
        'account' => Account::class,
        'department' => Department::class,
        'event' => Event::class,
        'hdm' => Hdm::class,
        'list' => Collection::class,
        'product' => Product::class,
        'receipt' => Receipt::class,
        'return' => ReturnReceipt::class,
        'usage' => Usage::class,
        'webhook_endpoint' => WebhookEndpoint::class,
    ];

    /**
     * @param mixed $value
     * @return mixed
     */
    public static function convert($value)
    {
        if (!is_array($value)) {
            return $value;
        }
        if (self::isList($value)) {
            return array_map([self::class, 'convert'], $value);
        }
        // An event's data holds the receipt itself under "object", so only a string names a type.
        $type = $value['object'] ?? null;
        $class = is_string($type) && isset(self::TYPES[$type]) ? self::TYPES[$type] : ChekitObject::class;
        return $class::from($value);
    }

    /**
     * @param array<mixed> $value
     */
    private static function isList(array $value): bool
    {
        return $value === [] || array_keys($value) === range(0, count($value) - 1);
    }
}
