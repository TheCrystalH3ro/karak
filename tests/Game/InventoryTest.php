<?php

declare(strict_types=1);

namespace App\Tests\Game;

use App\Entity\Inventory;
use App\Entity\Items\Key;
use App\Entity\Items\Treasure;
use App\Entity\Items\Weapon;
use App\Enums\ItemType;
use App\Exceptions\InvalidDiscardException;
use App\Exceptions\InventoryFullException;
use App\Exceptions\MissingKeyException;
use App\Game\ItemSlot;
use PHPUnit\Framework\TestCase;

final class InventoryTest extends TestCase
{
    public function testAcquireAddsWhenThereIsSpace(): void
    {
        $inventory = new Inventory();
        $weapon = new Weapon(1);

        self::assertNull($inventory->acquire($weapon));
        self::assertSame($weapon, $inventory->getItems(ItemType::Weapons)[0]);
    }

    public function testFullSectionRequiresDiscard(): void
    {
        $inventory = new Inventory([new Weapon(1), new Weapon(2)]);

        $this->expectException(InventoryFullException::class);
        $inventory->acquire(new Weapon(3));
    }

    public function testSwapReturnsDiscardedItem(): void
    {
        $old = new Weapon(1);
        $inventory = new Inventory([$old, new Weapon(2)]);
        $new = new Weapon(3);

        $left = $inventory->acquire($new, new ItemSlot(ItemType::Weapons, 0));

        self::assertSame($old, $left);
        self::assertContains($new, $inventory->getItems(ItemType::Weapons));
    }

    public function testInvalidDiscardLeavesInventoryUntouched(): void
    {
        $inventory = new Inventory([new Weapon(1), new Weapon(2)]);

        try {
            $inventory->acquire(new Weapon(3), new ItemSlot(ItemType::Scrolls, 0));
            self::fail('Mala vyhodiť InvalidDiscardException.');
        } catch (InvalidDiscardException) {
            self::assertCount(2, $inventory->getItems(ItemType::Weapons));
        }
    }

    public function testOpenChestSpendsKey(): void
    {
        $inventory = new Inventory(keys: [new Key()]);
        $inventory->openChest(new Treasure(3));

        self::assertCount(0, $inventory->getItems(ItemType::Keys));
        self::assertCount(1, $inventory->getItems(ItemType::Treasures));
    }

    public function testOpenChestWithoutKeyFails(): void
    {
        $this->expectException(MissingKeyException::class);
        (new Inventory())->openChest(new Treasure(3));
    }
}
