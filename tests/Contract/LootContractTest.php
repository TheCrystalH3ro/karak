<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Game\Domain\Dungeon\Tokens\ItemToken;
use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use App\Game\Domain\Dungeon\Tokens\TreasureToken;
use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\Item\Key;
use App\Game\Domain\Item\Weapon;

final class LootContractTest extends ContractTestCase
{
    private function fullWeapons(): Inventory
    {
        return new Inventory([new Weapon(1), new Weapon(2)]);
    }

    /** Víťazstvo nad monštrom s dropom pri plnom inventári, hra čaká na voľbu. */
    private function awaitingChoice(): array
    {
        [$session, [$alice], [$hero]] = $this->game(1, $this->twoTileMap(['X-1Y0' => new MonsterToken(1, new Weapon(3))]));
        $this->giveInventory($hero, $this->fullWeapons());

        $this->act($alice, $this->path($session, 'move'), ['direction' => 'West']);
        $this->act($alice, $this->path($session, 'attack'));

        return [$session, $alice];
    }

    public function testKeepNewItemAndSwap(): void
    {
        [$session, $alice] = $this->awaitingChoice();

        $updates = $this->act($alice, $this->path($session, 'loot'), ['keepNew' => true, 'discard' => ['type' => 'weapons', 'index' => 0]]);

        self::assertSame(['InventoryChanged', 'TokenChanged', 'TurnChanged'], $this->types($updates));
        self::assertSame([2, 3], array_column($updates[0]['data']['inventory']['weapons'], 'bonus'));
        self::assertSame(['type' => 'item', 'item' => ['type' => 'weapon', 'bonus' => 1]], $updates[1]['data']['token']); // zahodený ostáva ležať
        $this->assertContract('events_loot_swap', $updates);
    }

    public function testLeaveNewItemOnTheGround(): void
    {
        [$session, $alice] = $this->awaitingChoice();

        $updates = $this->act($alice, $this->path($session, 'loot'), ['keepNew' => false]);

        self::assertSame(['InventoryChanged', 'TokenChanged', 'TurnChanged'], $this->types($updates));
        self::assertSame([1, 2], array_column($updates[0]['data']['inventory']['weapons'], 'bonus'));
        self::assertSame('item', $updates[1]['data']['token']['type']);
        $this->assertContract('events_loot_leave', $updates);
    }

    public function testPickupGroundItem(): void
    {
        [$session, [$alice]] = $this->game(1, $this->twoTileMap(['X-1Y0' => new ItemToken(new Weapon(2))]), -1, 0);

        $updates = $this->act($alice, $this->path($session, 'pickup'), []);

        self::assertSame(['InventoryChanged', 'TokenChanged', 'TurnChanged'], $this->types($updates));
        self::assertSame([['type' => 'weapon', 'bonus' => 2]], $updates[0]['data']['inventory']['weapons']);
        self::assertNull($updates[1]['data']['token']);
        $this->assertContract('events_pickup', $updates);
    }

    public function testPickupWithSwapLeavesDiscardedItemOnTheGround(): void
    {
        [$session, [$alice], [$hero]] = $this->game(1, $this->twoTileMap(['X-1Y0' => new ItemToken(new Weapon(3))]), -1, 0);
        $this->giveInventory($hero, $this->fullWeapons());

        $updates = $this->act($alice, $this->path($session, 'pickup'), ['discard' => ['type' => 'weapons', 'index' => 1]]);

        self::assertSame([1, 3], array_column($updates[0]['data']['inventory']['weapons'], 'bonus'));
        self::assertSame(['type' => 'item', 'item' => ['type' => 'weapon', 'bonus' => 2]], $updates[1]['data']['token']);
        $this->assertContract('events_pickup_swap', $updates);
    }

    public function testOpenChestSpendsKeyAndGivesTreasure(): void
    {
        [$session, [$alice], [$hero]] = $this->game(1, $this->twoTileMap(['X-1Y0' => new TreasureToken(4)]), -1, 0);
        $this->giveInventory($hero, new Inventory(keys: [new Key()]));

        $updates = $this->act($alice, $this->path($session, 'open-chest'));

        self::assertSame(['InventoryChanged', 'TokenChanged', 'TurnChanged'], $this->types($updates));
        self::assertSame([], $updates[0]['data']['inventory']['keys']);
        self::assertSame(4, $updates[0]['data']['treasure']);
        self::assertNull($updates[1]['data']['token']);
        $this->assertContract('events_open_chest', $updates);
    }

    public function testActionsAcceptedContract(): void
    {
        [$session, $alice] = $this->awaitingChoice();

        $this->authRequest($alice, 'POST', $this->path($session, 'loot'), ['keepNew' => false]);

        self::assertResponseStatusCodeSame(202);
        $this->snapshotResponse('loot_202');
    }
}
