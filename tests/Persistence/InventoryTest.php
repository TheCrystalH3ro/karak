<?php

declare(strict_types=1);

namespace App\Tests\Persistence;

use App\Entity\Inventory;
use App\Entity\InventorySection;
use App\Entity\Items\Key;
use App\Entity\Items\Scrolls\DamageScroll;
use App\Entity\Items\Scrolls\HealthScroll;
use App\Entity\Items\Treasure;
use App\Entity\Items\Weapon;
use App\Enums\ItemType;
use App\Exceptions\InventoryFullException;
use PHPUnit\Framework\TestCase;

final class InventoryTest extends TestCase
{
    public function testAddItemToSection() : void
    {
        $section = new InventorySection();
        $item = new Weapon(1);

        $section->add($item);

        self::assertCount(1, $section->getItems());
        self::assertSame($item, $section->getItems()[0]);
    }

    public function testSectionCapacity() : void
    {
        $section = new InventorySection(2);

        self::assertFalse($section->isFull());

        $a = new Weapon(1);
        $section->add($a);

        self::assertFalse($section->isFull());

        $b = new Weapon(2);
        $section->add($b);

        self::assertTrue($section->isFull());
    }

    public function testSectionThrowsWhenFull() : void
    {
        $section = new InventorySection(1);
        $a = new Weapon(1);
        $b = new Weapon(2);

        $section->add($a);

        $this->expectException(InventoryFullException::class);

        $section->add($b);
    }

    public function testRemoveFromSectionReindexesArray() : void
    {
        $section = new InventorySection();

        $a = new Weapon(1);
        $b = new Weapon(2);
        $c = new Weapon(3);

        $section->add($a);
        $section->add($b);
        $section->add($c);

        $section->remove($b);

        $items = $section->getItems();

        self::assertEquals([0, 1], array_keys($items));
        self::assertSame($a, $items[0]);
        self::assertSame($c, $items[1]);
    }

    public function testInventoryAddsToCorrectSection() : void
    {
        $inventory = new Inventory();

        $inventory->add(new Weapon(1));

        $inventory->add(new DamageScroll());
        $inventory->add(new HealthScroll());

        self::assertCount(1, $inventory->getItems(ItemType::Weapons));
        self::assertCount(2, $inventory->getItems(ItemType::Scrolls));
        self::assertCount(0, $inventory->getItems(ItemType::Keys));
    }

    public function testTreasureIsUnlimited() : void
    {
        $inventory = new Inventory();

        for ($i = 0; $i < 10; $i++)
            $inventory->add(new Treasure(1));

        self::assertCount(10, $inventory->getItems(ItemType::Treasures));
        self::assertTrue($inventory->hasSpaceFor(new Treasure(1)));
    }

    public function testSectionsHasCorrectCapacities() : void
    {
        $inventory = new Inventory();

        self::assertTrue($inventory->hasSpaceFor(new Weapon(1)));

        $inventory->add(new Weapon(1));
        $inventory->add(new Weapon(2));

        self::assertFalse($inventory->hasSpaceFor(new Weapon(1)));

        $key = new Key();

        self::assertTrue($inventory->hasSpaceFor($key));

        $inventory->add($key);

        self::assertFalse($inventory->hasSpaceFor(new Key()));

        self::assertTrue($inventory->hasSpaceFor(new DamageScroll()));

        for($i = 0; $i < 3; $i++)
            $inventory->add(new DamageScroll());

        self::assertFalse($inventory->hasSpaceFor(new DamageScroll()));
    }

    public function testItemsAreRemovedCorrectly() : void
    {
        $inventory = new Inventory();
        $item = new Weapon(1);

        $inventory->add($item);

        $items = $inventory->getItems(ItemType::Weapons);

        self::assertCount(1, $items);
        self::assertSame($item, $items[0]);

        $inventory->remove($item);

        self::assertEmpty($inventory->getItems(ItemType::Weapons));
    }
}
