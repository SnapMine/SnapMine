<?php

namespace SnapMine\Registry;

/**
 * @template T of object
 */
final class Registry implements \IteratorAggregate, \Countable
{
    /**
     * @var list<Holder<T>>
     */
    private array $byId = [];
    /**
     * @var array<string, Holder<T>>
     */
    private array $byKey = [];
    private bool $frozen = false;

    /**
     * @param RegistryKey<T> $key
     */
    public function __construct(public readonly RegistryKey $key)
    {
    }

    /**
     * @param T $value
     * @return Holder<T>
     */
    public function register(Identifier $id, object $value): Holder
    {
        if ($this->frozen) {
            throw new \LogicException("Registry {$this->key->id} is frozen");
        }
        if (isset($this->byKey[(string)$id])) {
            throw new \LogicException("Duplicate entry $id in {$this->key->id}");
        }
        $holder = new Holder($id, count($this->byId), $value);
        $this->byId[] = $holder;
        $this->byKey[(string)$id] = $holder;
        return $holder;
    }

    /**
     * @return Holder<T>
     */
    public function get(Identifier|string $id): Holder
    {
        return $this->byKey[(string)($id instanceof Identifier ? $id : Identifier::of($id))]
            ?? throw new \OutOfBoundsException("Unknown $id in {$this->key->id}");
    }

    /**
     * @return Holder<T>|null
     */
    public function byId(int $id): ?Holder
    {
        return $this->byId[$id] ?? null;
    }

    /**
     * Find the holder of a specific value (identity comparison).
     *
     * @param T $value
     * @return Holder<T>
     * @throws \OutOfBoundsException if the value is not registered
     */
    public function of(object $value): Holder
    {
        foreach ($this->byId as $holder) {
            if ($holder->value === $value) {
                return $holder;
            }
        }

        throw new \OutOfBoundsException("Value of " . $value::class . " is not registered in {$this->key->id}");
    }

    public function freeze(): void
    {
        $this->frozen = true;
    }

    public function count(): int
    {
        return count($this->byId);
    }

    public function getIterator(): \Generator
    {
        yield from $this->byId;
    }
}