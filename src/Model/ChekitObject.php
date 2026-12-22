<?php

declare(strict_types=1);

namespace Chekit\Model;

/**
 * An object the API returned. Read fields as properties ($receipt->total) or array keys
 * ($receipt['total']); nested objects are objects too ($receipt->payments->card).
 *
 * Fields the SDK does not know yet still work, so a newer API never breaks an older SDK.
 * Money and quantities stay decimal strings ("12500.00", "1.250"): never parse them as float.
 *
 * @implements \ArrayAccess<string, mixed>
 * @implements \IteratorAggregate<string, mixed>
 */
class ChekitObject implements \ArrayAccess, \JsonSerializable, \IteratorAggregate, \Countable
{
    /** @var array<string, mixed> The JSON, as received. */
    private $raw;

    /** @var array<string, mixed> Converted values, built on first read. */
    private $values = [];

    /**
     * @param array<string, mixed> $raw
     */
    final public function __construct(array $raw = [])
    {
        $this->raw = $raw;
    }

    /**
     * @param array<string, mixed> $raw
     * @return static
     */
    public static function from(array $raw)
    {
        return new static($raw);
    }

    /** @return mixed */
    public function __get(string $name)
    {
        if (!array_key_exists($name, $this->raw)) {
            return null;
        }
        if (!array_key_exists($name, $this->values)) {
            $this->values[$name] = ObjectFactory::convert($this->raw[$name]);
        }
        return $this->values[$name];
    }

    public function __isset(string $name): bool
    {
        return isset($this->raw[$name]);
    }

    /** The field's value, or $default when the API did not send it. */
    public function get(string $name, $default = null)
    {
        return array_key_exists($name, $this->raw) ? $this->__get($name) : $default;
    }

    /**
     * The JSON as received, with nested objects as arrays.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->raw;
    }

    /** @return array<string, mixed> */
    #[\ReturnTypeWillChange]
    public function jsonSerialize()
    {
        return $this->raw;
    }

    #[\ReturnTypeWillChange]
    public function offsetExists($offset)
    {
        return isset($this->raw[$offset]);
    }

    /** @return mixed */
    #[\ReturnTypeWillChange]
    public function offsetGet($offset)
    {
        return $this->__get((string) $offset);
    }

    #[\ReturnTypeWillChange]
    public function offsetSet($offset, $value)
    {
        throw new \LogicException('API objects are read-only. Send changes with the service method, e.g. $client->products->update().');
    }

    #[\ReturnTypeWillChange]
    public function offsetUnset($offset)
    {
        throw new \LogicException('API objects are read-only.');
    }

    public function getIterator(): \Iterator
    {
        foreach (array_keys($this->raw) as $key) {
            yield $key => $this->__get((string) $key);
        }
    }

    public function count(): int
    {
        return count($this->raw);
    }
}
