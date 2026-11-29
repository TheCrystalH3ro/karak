<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Items\Key;
use App\Entity\Items\Scroll;
use App\Entity\Items\Treasure;
use App\Entity\Items\Weapon;
use App\Enums\ItemType;
use App\Exceptions\InvalidDiscardException;
use App\Exceptions\InventoryFullException;
use App\Exceptions\MissingKeyException;
use App\Game\ItemSlot;
use LogicException;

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

    private static function typeOf(Item $item): ItemType
    {
        return match (true) {
            $item instanceof Weapon => ItemType::Weapons,
            $item instanceof Scroll => ItemType::Scrolls,
            $item instanceof Key => ItemType::Keys,
            $item instanceof Treasure => ItemType::Treasures,
            default => throw new LogicException('Neznámy typ predmetu : ' . $item::class)
        };
    }

    public static function capacities(): array
    {
        return [
            ItemType::Weapons->toString() => self::MAX_WEAPONS,
            ItemType::Scrolls->toString() => self::MAX_SCROLLS,
            ItemType::Keys->toString() => self::MAX_KEYS
        ];
    }

    private function section(ItemType $type) : InventorySection
    {
        return match ($type)
        {
            ItemType::Weapons => $this->weapons,
            ItemType::Scrolls => $this->scrolls,
            ItemType::Keys => $this->keys,
            ItemType::Treasures => $this->treasures
        };
    }

    public function hasSpaceFor(Item $item) : bool
    {
        $section = $this->section(self::typeOf($item));
        return !$section->isFull();
    }

    public function add(Item $item) : void
    {
        $section = $this->section(self::typeOf($item));
        $section->add($item);
    }

    public function remove(Item $item) : void
    {
        $section = $this->section(self::typeOf($item));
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

    public function getItemAt(ItemType $type, int $index) : ?Item
    {
        return $this->getItems($type)[$index] ?? null;
    }

    public function acquire(Item $incoming, ?ItemSlot $discard = null): ?Item
    {
        if ($this->hasSpaceFor($incoming))
        {
            $this->add($incoming);
            return null;
        }

        if ($discard === null)
            throw new InventoryFullException();

        $type = self::typeOf($incoming);
        $outgoing = $discard->type === $type ? $this->getItemAt($type, $discard->index) : null;

        if ($outgoing === null)
            throw new InvalidDiscardException();

        $this->remove($outgoing);
        $this->add($incoming);

        return $outgoing;
    }

    public function openChest(Treasure $loot) : void
    {
        $key = $this->getItems(ItemType::Keys)[0] ?? throw new MissingKeyException();

        $this->remove($key);
        $this->add($loot);
    }

    public function treasureTotal(): int
    {
        return array_sum(array_map(
            fn (Treasure $t) => $t->getValue(),
            $this->getItems(ItemType::Treasures)
        ));
    }
}
