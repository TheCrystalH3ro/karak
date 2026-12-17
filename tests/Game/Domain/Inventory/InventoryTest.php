<?php

declare(strict_types=1);

namespace App\Tests\Game\Domain\Inventory;

use App\Game\Domain\Inventory\Exceptions\InvalidDiscardException;
use App\Game\Domain\Inventory\Exceptions\InventoryFullException;
use App\Game\Domain\Inventory\Exceptions\MissingKeyException;
use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\Inventory\InventorySlot;
use App\Game\Domain\Item\ItemType;
use App\Game\Domain\Item\Key;
use App\Game\Domain\Item\Scrolls\DamageScroll;
use App\Game\Domain\Item\Scrolls\HealthScroll;
use App\Game\Domain\Item\Treasure;
use App\Game\Domain\Item\Weapon;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class InventoryTest extends TestCase
{
    public function testItemsGoToTheirOwnGroup(): void
    {
        $inventory = Inventory::of(new Weapon(1), new HealthScroll(), new DamageScroll());

        self::assertCount(1, $inventory->items(ItemType::Weapons));
        self::assertCount(2, $inventory->items(ItemType::Scrolls));
        self::assertCount(0, $inventory->items(ItemType::Keys));
    }

    public function testTreasureIsUnlimitedAndSummed(): void
    {
        $inventory = Inventory::of(new Treasure(1), new Treasure(2), new Treasure(3), new Treasure(4));

        self::assertCount(4, $inventory->items(ItemType::Treasures));
        self::assertSame(10, $inventory->treasureTotal());
        self::assertTrue($inventory->hasSpaceFor(new Treasure(1)));
    }

    public function testCapacityIsPerGroupAndAFullGroupDoesNotBlocksOthers(): void
    {
        $inventory = Inventory::of(new Weapon(1), new Weapon(2), new Key());

        self::assertFalse($inventory->hasSpaceFor(new Weapon(3)));
        self::assertFalse($inventory->hasSpaceFor(new Key()));
        self::assertTrue($inventory->hasSpaceFor(new HealthScroll()));
        self::assertSame(['weapons' => 2, 'scrolls' => 3, 'keys' => 1], Inventory::capacities());
    }

    public function testWithReturnsANewInventoryAndKeepsTheOriginal(): void
    {
        $original = Inventory::of(new Weapon(1));
        $extended = $original->with(new Weapon(2));

        self::assertSame([1], $this->bonuses($original));
        self::assertSame([1, 2], $this->bonuses($extended));
    }

    public function testWithOnAFullGroupFails(): void
    {
        $this->expectException(InventoryFullException::class);

        Inventory::of(new Key())->with(new Key());
    }

    public function testWithoutRemovesExactlyThatInstance(): void
    {
        $a = new Weapon(1);
        $b = new Weapon(2);

        $remaining = Inventory::of($a, $b)->without($a)->items(ItemType::Weapons);

        self::assertCount(1, $remaining);
        self::assertSame($b, $remaining[0]);
    }

    public function testAcquireWithSpaceLeavesNothingOnTheGround(): void
    {
        $acquisition = Inventory::of(new Weapon(1))->acquire(new Weapon(2));

        self::assertNull($acquisition->left);
        self::assertSame([1, 2], $this->bonuses($acquisition->inventory));
    }

    public function testFullGroupRequiresADiscard(): void
    {
        $this->expectException(InventoryFullException::class);

        Inventory::of(new Weapon(1), new Weapon(2))->acquire(new Weapon(3));
    }

    public function testSwapReturnsTheReplacedItemAndLeavesOriginalUntouched(): void
    {
        $first = new Weapon(1);
        $full = Inventory::of($first, new Weapon(2));

        $acquisition = $full->acquire(new Weapon(3), new InventorySlot(ItemType::Weapons, 0));

        self::assertSame($first, $acquisition->left);
        self::assertSame([2, 3], $this->bonuses($acquisition->inventory));
        self::assertSame([1, 2], $this->bonuses($full));
    }

    public function testDiscardFromAnotherGroupIsRejectedAndNothingChanges(): void
    {
        $full = Inventory::of(new Weapon(1), new Weapon(2));

        try {
            $full->acquire(new Weapon(3), new InventorySlot(ItemType::Scrolls, 0));
            self::fail('Mala vyhodiť InvalidDiscardException.');
        } catch (InvalidDiscardException) {
            self::assertSame([1, 2], $this->bonuses($full));
        }
    }

    public function testDiscardOutsideTheGroupIsRejected(): void
    {
        $this->expectException(InvalidDiscardException::class);

        Inventory::of(new Weapon(1), new Weapon(2))->acquire(new Weapon(3), new InventorySlot(ItemType::Weapons, 5));
    }

    public function testOpeningAChestSpendsTheKeyAndAddsTheTreasure(): void
    {
        $opened = Inventory::of(new Key())->openChest(new Treasure(4));

        self::assertCount(0, $opened->items(ItemType::Keys));
        self::assertSame(4, $opened->treasureTotal());
    }

    public function testOpeningAChestWithoutAKeyFails(): void
    {
        $this->expectException(MissingKeyException::class);

        Inventory::empty()->openChest(new Treasure(1));
    }

    public function testConstructorRejectsMoreItemsThanTheCapacityAllows(): void
    {
        $this->expectException(InventoryFullException::class);

        new Inventory(weapons: [new Weapon(1), new Weapon(2), new Weapon(3)]);
    }

    public function testConstructorRejectsAnItemInTheWrongGroup(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Inventory(weapons: [new Key()]);
    }

    public function testEqualInventoriesAreEqual(): void
    {
        self::assertEquals(Inventory::of(new Weapon(1), new Key()), new Inventory(weapons: [new Weapon(1)], keys: [new Key()]));
    }

    /** @return list<int> */
    private function bonuses(Inventory $inventory): array
    {
        return array_map(fn (Weapon $w) => $w->bonus(), $inventory->items(ItemType::Weapons));
    }
}
