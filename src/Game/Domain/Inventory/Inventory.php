<?php

declare(strict_types=1);

namespace App\Game\Domain\Inventory;

use App\Game\Domain\Inventory\Exceptions\InvalidDiscardException;
use App\Game\Domain\Inventory\Exceptions\InventoryFullException;
use App\Game\Domain\Inventory\Exceptions\MissingKeyException;
use App\Game\Domain\Item\Item;
use App\Game\Domain\Item\ItemType;
use App\Game\Domain\Item\Key;
use App\Game\Domain\Item\Scroll;
use App\Game\Domain\Item\Treasure;
use App\Game\Domain\Item\Weapon;
use InvalidArgumentException;
use LogicException;

final readonly class Inventory
{
    private const MAX_WEAPONS = 2;
    private const MAX_SCROLLS = 3;
    private const MAX_KEYS = 1;

    /** @var array<string, InventorySection> */
    private array $sections;

    /**
     * @param Weapon[] $weapons
     * @param Scroll[] $scrolls
     * @param Key[] $keys
     * @param Treasure[] $treasures
     */
    public function __construct(array $weapons = [], array $scrolls = [], array $keys = [], array $treasures = [])
    {
        $groups = [
            ItemType::Weapons->name => InventorySection::of(self::MAX_WEAPONS, $weapons),
            ItemType::Scrolls->name => InventorySection::of(self::MAX_SCROLLS, $scrolls),
            ItemType::Keys->name => InventorySection::of(self::MAX_KEYS, $keys),
            ItemType::Treasures->name => InventorySection::of(items: $treasures)
        ];

        foreach (ItemType::cases() as $type)
        {
            $section = $groups[$type->name];

            foreach ($section->items() as $item)
            {
                if (self::typeOf($item) !== $type)
                    throw new InvalidArgumentException(sprintf('Predmet %s nepatrí do skupiny %s.', $item::class, $type->name));
            }
        }

        $this->sections = $groups;
    }

    public static function empty(): self
    {
        return new self();
    }

    public static function of(Item ...$items): self
    {
        $inventory = new self();

        foreach ($items as $item)
            $inventory = $inventory->with($item);

        return $inventory;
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

    private function section(Item $item) : InventorySection
    {
        $type = self::typeOf($item);
        return $this->sections[$type->name];
    }

    public function hasSpaceFor(Item $item) : bool
    {
        $section = $this->section($item);
        return !$section->isFull();
    }

    public function with(Item $item): self
    {
        $groups = $this->sections;
        $name = self::typeOf($item)->name;

        $group = $groups[$name];

        $groups[$name] = $group->with($item);

        return self::fromGroups($groups);
    }

    public function without(Item $item): self
    {
        $groups = $this->sections;
        $name = self::typeOf($item)->name;
        $group = $groups[$name];

        $groups[$name] = $group->without($item);

        return self::fromGroups($groups);
    }

    /**
     * @return list<Item>
     */
    public function items(ItemType $type) : array
    {
        return $this->sections[$type->name]->items();
    }

    public function itemAt(ItemType $type, int $index) : ?Item
    {
        return $this->items($type)[$index] ?? null;
    }

    public function acquire(Item $incoming, ?InventorySlot $discard = null): Acquisition
    {
        if ($this->hasSpaceFor($incoming))
        {
            return new Acquisition($this->with($incoming), null);
        }

        if ($discard === null)
            throw new InventoryFullException();

        $type = self::typeOf($incoming);
        $outgoing = $discard->type === $type ? $this->itemAt($type, $discard->index) : null;

        if ($outgoing === null)
            throw new InvalidDiscardException();

        return new Acquisition($this->without($outgoing)->with($incoming), $outgoing);
    }

    public function openChest(Treasure $loot) : self
    {
        $key = $this->items(ItemType::Keys)[0] ?? throw new MissingKeyException();

        return $this->without($key)->with($loot);
    }

    public function treasureTotal(): int
    {
        return array_sum(array_map(
            fn (Treasure $t) => $t->value(),
            $this->items(ItemType::Treasures)
        ));
    }

    /** @param array<string, InventorySection> $sections */
    private static function fromGroups(array $sections): self
    {
        return new self(
            weapons: $sections[ItemType::Weapons->name]->items(),
            scrolls: $sections[ItemType::Scrolls->name]->items(),
            keys: $sections[ItemType::Keys->name]->items(),
            treasures: $sections[ItemType::Treasures->name]->items(),
        );
    }
}
