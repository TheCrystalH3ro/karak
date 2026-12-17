<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Tiles\RoomTile;
use App\Game\Domain\Dungeon\Tiles\TunnelTile;
use App\Game\Domain\Dungeon\Tokens\EmptyToken;
use App\Game\Domain\Dungeon\Tokens\ItemToken;
use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use App\Game\Domain\Dungeon\Tokens\TreasureToken;
use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\Item\Key;
use App\Game\Domain\Item\Scrolls\HealthScroll;
use App\Game\Domain\Item\Treasure;
use App\Game\Domain\Item\Weapon;
use App\Game\Domain\Turn\TurnState;
use App\Game\Infrastructure\Persistence\GameRecord;
use App\Identity\User;

final class StateContractTest extends ContractTestCase
{
    private function state(GameRecord $session, User $user): array
    {
        $this->authRequest($user, 'GET', $this->path($session, 'state'));
        self::assertResponseStatusCodeSame(200);

        return $this->json();
    }

    public function testInitialState(): void
    {
        [$session, [$alice]] = $this->game(1, $this->twoTileMap());
        $state = $this->state($session, $alice);

        self::assertSame(0, $state['version']);
        self::assertSame('active', $state['status']);
        self::assertSame('normal', $state['turnState']);
        self::assertSame(4, $state['movesRemaining']);
        self::assertSame([$alice->id()], $state['turnOrder']);
        self::assertNull($state['pendingItem']);
        self::assertSame($alice->id(), $state['localUserId']);
        $this->snapshotResponse('state_initial');
    }

    public function testPlayersCarryHudFieldsAndFollowTurnOrder(): void
    {
        [$session, [$alice, $bob], [$heroA, $heroB]] = $this->game(2, $this->twoTileMap());
        $this->giveInventory($heroA, new Inventory([new Weapon(1)], [new HealthScroll()], [new Key()], [new Treasure(3), new Treasure(2)]));
        $this->setHeroHealth($heroB, 3);

        $state = $this->state($session, $bob);

        self::assertSame([$alice->id(), $bob->id()], $state['turnOrder']);
        self::assertSame([$alice->id(), $bob->id()], array_column($state['players'], 'userId'));
        self::assertSame(['weapons' => 2, 'scrolls' => 3, 'keys' => 1], $state['inventoryCapacity']);

        [$a, $b] = $state['players'];
        self::assertSame(5, $a['treasure']);
        self::assertSame(5, $a['maxHealth']);
        self::assertSame([], $b['inventory']['weapons']);
        self::assertSame(0, $b['treasure']);
        self::assertSame(3, $b['health']);
        self::assertArrayNotHasKey('treasures', $a['inventory']); // poklady idú len ako súčet

        $this->snapshotResponse('state_two_players_inventories');
    }

    public function testTokensAreSentInPublicForm(): void
    {
        $map = $this->dungeonState([
            'X0Y0' => new TunnelTile([Direction::North, Direction::East, Direction::South, Direction::West]),
            'X-1Y0' => new RoomTile([Direction::East]),
            'X1Y0' => new RoomTile([Direction::West]),
            'X0Y1' => new TunnelTile([Direction::South]),
        ], [
            'X0Y0' => new EmptyToken(),
            'X-1Y0' => new MonsterToken(7, new Weapon(2)),
            'X1Y0' => new TreasureToken(5),
            'X0Y1' => new ItemToken(new Weapon(1)),
        ]);
        [$session, [$alice]] = $this->game(1, $map);

        $state = $this->state($session, $alice);

        self::assertStringNotContainsString('"drop"', (string) $this->client->getResponse()->getContent());
        self::assertSame(['type' => 'monster', 'strength' => 7], $this->tokenAt($state, -1, 0));
        self::assertSame(['type' => 'treasure'], $this->tokenAt($state, 1, 0));
        self::assertSame(['type' => 'item', 'item' => ['type' => 'weapon', 'bonus' => 1]], $this->tokenAt($state, 0, 1));
        self::assertSame(['type' => 'empty'], $this->tokenAt($state, 0, 0));
        $this->snapshotResponse('state_tokens_public');
    }

    public function testPendingItemDuringLootChoice(): void
    {
        [$session, [$alice]] = $this->game(1, $this->twoTileMap());
        $this->setTurn($session, TurnState::AwaitingLootChoice, pending: new Weapon(3));

        $state = $this->state($session, $alice);

        self::assertSame('awaiting_loot_choice', $state['turnState']);
        self::assertSame(['type' => 'weapon', 'bonus' => 3], $state['pendingItem']);
        $this->snapshotResponse('state_awaiting_loot_choice');
    }

    public function testStateVersionMatchesTheEventStream(): void
    {
        [$session, [$alice]] = $this->game(1, $this->twoTileMap());
        $updates = $this->act($alice, $this->path($session, 'move'), ['direction' => 'West']);

        $state = $this->state($session, $alice);

        self::assertSame(end($updates)['data']['version'], $state['version']);
    }

    private function tokenAt(array $state, int $x, int $y): ?array
    {
        foreach ($state['tiles'] as $tile)
            if ($tile['position'] === ['x' => $x, 'y' => $y])
                return $tile['token'];

        self::fail("Dlaždica ($x,$y) nie je v odpovedi.");
    }
}
