<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Items\Key;
use App\Entity\Items\Scroll;
use App\Entity\Items\Treasure;
use App\Entity\Items\Weapon;
use App\Enums\ItemType;

final class Inventory
{
    private const MAX_WEAPONS = 2;
    private const MAX_SCROLLS = 3;
    private const MAX_KEYS = 1;

    private InventorySection $weapons;

    private InventorySection $scrolls;

    private InventorySection $keys;

    private InventorySection $treasures;

    /**
     * @param Weapon[] $weapons
     * @param Scroll[] $scrolls
     * @param Key[] $keys
     * @param Treasure[] $treasures
     */
    public function __construct(array $weapons = [], array $scrolls = [], array $keys = [], array $treasures = [])
    {
        $this->weapons = new InventorySection(self::MAX_WEAPONS, $weapons);
        $this->scrolls = new InventorySection(self::MAX_SCROLLS, $scrolls);
        $this->keys = new InventorySection(self::MAX_KEYS, $keys);
        $this->treasures = new InventorySection(items: $treasures);
    }

    private function getInventorySection(Item $item) : InventorySection | null
    {
        if ($item instanceof Weapon)
            return $this->weapons;

        if ($item instanceof Scroll)
            return $this->scrolls;

        if ($item instanceof Key)
            return $this->keys;

        if ($item instanceof Treasure)
            return $this->treasures;

        return null;
    }

    public function hasSpaceFor(Item $item) : bool
    {
        $section = $this->getInventorySection($item);

        if ($section == null)
            return false;

        return !$section->isFull();
    }

    public function add(Item $item) : void
    {
        $section = $this->getInventorySection($item);

        if ($section == null)
            return;

        $section->add($item);
    }

    public function remove(Item $item) : void
    {
        $section = $this->getInventorySection($item);

        if ($section == null)
            return;

        $section->remove($item);
    }

    /**
     * @return Item[]
     */
    public function getItems(ItemType $type) : array
    {
        return match ($type)
        {
            ItemType::Weapons => $this->weapons->getItems(),
            ItemType::Scrolls => $this->scrolls->getItems(),
            ItemType::Keys => $this->keys->getItems(),
            ItemType::Treasures => $this->treasures->getItems()
        };
    }
}
