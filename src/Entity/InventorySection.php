<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Item;
use App\Exceptions\InventoryFullException;

class InventorySection
{
    /** @param Item[] $items */
    public function __construct(
        private readonly ?int $maxCapacity = null,
        private array $items = []
    ) {
    }

    public function isFull() : bool
    {
        if ($this->maxCapacity == null)
            return false;

        return count($this->items) >= $this->maxCapacity;
    }

    public function add(Item $item) : void
    {
        if($this->isFull())
            throw new InventoryFullException();

        $this->items[] = $item;
    }

    public function remove(Item $item) : void
    {
        foreach ($this->items as $key => $existing)
        {
            if ($existing === $item)
            {
                unset($this->items[$key]);
                $this->items = array_values($this->items);
                return;
            }
        }
    }

    public function getItems() : array
    {
        return $this->items;
    }
}
