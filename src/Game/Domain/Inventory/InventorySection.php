<?php

declare(strict_types=1);

namespace App\Game\Domain\Inventory;

use App\Game\Domain\Inventory\Exceptions\InventoryFullException;
use App\Game\Domain\Item\Item;

final readonly class InventorySection
{
    /** @param list<Item> $items */
    private function __construct(
        private ?int $maxCapacity = null,
        private array $items = []
    ) {
    }

    /** @param list<Item> $items */
    public static function of(?int $maxCapacity = null, array $items = []): self
    {
        if ($maxCapacity !== null && count($items) > $maxCapacity)
            throw new InventoryFullException();

        return new self($maxCapacity, $items);
    }

    public function with(Item $item): self
    {
        if ($this->isFull())
            throw new InventoryFullException();

        $items = $this->items;
        $items[] = $item;

        return new self($this->maxCapacity, $items);
    }

    public function without(Item $item): self
    {
        return new self($this->maxCapacity, array_values(array_filter($this->items, fn (Item $existing) => $existing !== $item)));
    }

    public function isFull() : bool
    {
        if ($this->maxCapacity == null)
            return false;

        return count($this->items) >= $this->maxCapacity;
    }

    public function items() : array
    {
        return $this->items;
    }
}
