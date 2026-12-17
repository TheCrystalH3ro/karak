<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Tiles\TunnelTile;
use App\Game\Domain\Dungeon\Tokens\ItemToken;
use App\Game\Domain\Item\Weapon;

final class MoveContractTest extends ContractTestCase
{
    private const ID = '3f6c1c0e-5b7a-4f1e-9c52-2a8f6d7b1e10';

    public function testAcceptedContract(): void
    {
        [$session, [$alice]] = $this->game(1, $this->twoTileMap());

        $this->authRequest($alice, 'POST', $this->path($session, 'move'), ['direction' => 'West']);

        self::assertResponseStatusCodeSame(202);
        self::assertCount(1, $this->queuedCommands());
        $this->snapshotResponse('move_202');
    }

    public function testValidation(): void
    {
        [$session, [$alice]] = $this->game(1, $this->twoTileMap());

        $this->authRequest($alice, 'POST', $this->path($session, 'move'), ['direction' => 'Northwest']);
        self::assertResponseStatusCodeSame(422);
        $this->snapshotResponse('move_422_invalid_direction');

        $this->authRequest($alice, 'POST', $this->path($session, 'move'), []);
        self::assertResponseStatusCodeSame(422);
        $this->snapshotResponse('move_422_missing_direction');
    }

    public function testClientCommandIdIsEchoedAndRetryIsIdempotent(): void
    {
        [$session, [$alice]] = $this->game(1, $this->twoTileMap());
        $body = ['direction' => 'West', 'commandId' => self::ID];

        $this->authRequest($alice, 'POST', $this->path($session, 'move'), $body);
        self::assertResponseStatusCodeSame(202);
        self::assertSame(self::ID, $this->json()['commandId']);

        $this->drainCommands();
        $updates = $this->publishedUpdates();
        self::assertSame(self::ID, $updates[0]['data']['commandId']);

        // rovnaký request znova (napr. po timeoute): 202, nič sa nezopakuje
        $this->authRequest($alice, 'POST', $this->path($session, 'move'), $body);
        self::assertResponseStatusCodeSame(202);
        self::assertSame(self::ID, $this->json()['commandId']);
        self::assertCount(0, $this->queuedCommands());
        self::assertSame([], $this->publishedUpdates());
    }

    public function testInvalidCommandId(): void
    {
        [$session, [$alice]] = $this->game(1, $this->twoTileMap());

        $this->authRequest($alice, 'POST', $this->path($session, 'move'), ['direction' => 'West', 'commandId' => 'nie-uuid']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('validation_failed', $this->json()['error']['code']);
        self::assertArrayHasKey('commandId', $this->json()['error']['fields']);
        $this->snapshotResponse('move_422_invalid_command_id');
    }

    public function testMoveToExploredEmptyTile(): void
    {
        [$session, [$alice]] = $this->game(1, $this->twoTileMap());

        $updates = $this->act($alice, $this->path($session, 'move'), ['direction' => 'West']);

        self::assertSame(['PlayerMoved'], $this->types($updates));
        $this->assertContract('events_move_explored_empty', $updates);
    }

    public function testMoveIntoNewRoomWithMonsterStartsCombat(): void
    {
        $map = $this->dungeonState(['X0Y0' => new TunnelTile([Direction::North, Direction::South, Direction::West])]);
        [$session, [$alice]] = $this->game(1, $map);

        $updates = $this->act($alice, $this->path($session, 'move'), ['direction' => 'West']);

        self::assertSame(['PlayerMoved'], $this->types($updates));
        self::assertSame('awaiting_attack', $updates[0]['data']['turnState']);
        self::assertSame('room', $updates[0]['data']['tilePlaced']['type']);
        self::assertSame('monster', $updates[0]['data']['tokenPlaced']['type']);
        self::assertArrayNotHasKey('drop', $updates[0]['data']['tokenPlaced']);
        $this->assertContract('events_move_new_room_monster', $updates);
    }

    public function testLastMoveEndsTheTurn(): void
    {
        [$session, [$alice, $bob]] = $this->game(2, $this->twoTileMap());

        for ($i = 0; $i < 3; $i++)
            $this->setTurn($session, $session->turnState(), moveCount: $session->movesRemaining() - 1);

        $updates = $this->act($alice, $this->path($session, 'move'), ['direction' => 'West']);

        self::assertSame(['PlayerMoved', 'TurnChanged'], $this->types($updates));
        self::assertSame($bob->id(), $updates[1]['data']['activeUserId']);
        self::assertSame(2, $updates[1]['data']['turnNumber']);
        $this->assertContract('events_move_last_step_turn_changed', $updates);
    }

    public function testMoveOntoGroundItemDoesNotStartCombat(): void
    {
        [$session, [$alice]] = $this->game(1, $this->twoTileMap(['X-1Y0' => new ItemToken(new Weapon(1))]));

        $updates = $this->act($alice, $this->path($session, 'move'), ['direction' => 'West']);

        self::assertSame(['PlayerMoved'], $this->types($updates));
        self::assertSame('normal', $updates[0]['data']['turnState']);
        $this->assertContract('events_move_onto_ground_item', $updates);
    }

    public function testBlockedMoveIsRejectedAsPrivateEvent(): void
    {
        $map = $this->dungeonState(['X0Y0' => new TunnelTile([Direction::North, Direction::South, Direction::West])]);
        [$session, [$alice]] = $this->game(1, $map);

        $updates = $this->act($alice, $this->path($session, 'move'), ['direction' => 'East']);

        self::assertSame(['CommandRejected'], $this->types($updates));
        self::assertTrue($updates[0]['private']);
        self::assertNull($updates[0]['id']);
        self::assertStringEndsWith("/users/{$alice->id()}", $updates[0]['topics'][0]);
        self::assertArrayNotHasKey('version', $updates[0]['data']);
        $this->assertContract('events_move_blocked_rejected', $updates);
    }

    public function testEveryBroadcastEventIsPrivateAndSessionScoped(): void
    {
        [$session, [$alice]] = $this->game(1, $this->twoTileMap());

        $updates = $this->act($alice, $this->path($session, 'move'), ['direction' => 'West']);

        self::assertTrue($updates[0]['private']);
        self::assertStringEndsWith('/' . $session->id(), $updates[0]['topics'][0]);
        self::assertSame("urn:karak:{$session->id()}:{$updates[0]['data']['version']}", $updates[0]['id']);
    }
}
