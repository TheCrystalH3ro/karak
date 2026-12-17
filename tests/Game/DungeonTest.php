<?php

declare(strict_types=1);

namespace App\Tests\Game;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Dungeon;
use App\Game\Domain\Dungeon\Exceptions\InvalidMovementException;
use App\Game\Domain\Dungeon\Exceptions\InvalidPlacementException;
use App\Game\Domain\Dungeon\InvalidPlacementReason;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Dungeon\Tiles\RoomTile;
use App\Game\Domain\Dungeon\Tiles\TunnelTile;
use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use App\Game\Domain\Dungeon\Tokens\TreasureToken;
use App\Game\Infrastructure\Fake\FakeReturnableTileDeck;
use App\Game\Infrastructure\Fake\FakeTileDeck;
use App\Game\Infrastructure\Fake\FakeTokenBag;
use App\Tests\Factory\DungeonFactory;
use PHPUnit\Framework\TestCase;

final class DungeonTest extends TestCase
{
    public function testStartTile() : void
    {
        $start = new TunnelTile([Direction::North]);

        self::assertEquals($start, Dungeon::startingWith($start)->tileAt(new Position(0, 0)));
    }

    public function testPlacement() : void
    {
        $dungeon = DungeonFactory::dungeon();
        $tile = new TunnelTile([Direction::East]);

        $dungeon->placeTile(new Position(0, 0), Direction::West, $tile, new FakeTokenBag());

        self::assertEquals($tile, $dungeon->tileAt(new Position(-1, 0)));
    }

    public function testNoExitFromCurrentTile() : void
    {
        $reason = $this->placementReason(fn () => DungeonFactory::dungeon()->placeTile(new Position(0, 0), Direction::East, new TunnelTile([Direction::West]), new FakeTokenBag()));

        self::assertSame(InvalidPlacementReason::NO_EXIT, $reason);
    }

    public function testNoEntranceForNewTile() : void
    {
        $reason = $this->placementReason(fn () => DungeonFactory::dungeon()->placeTile(new Position(0, 0), Direction::West, new TunnelTile([Direction::South]), new FakeTokenBag()));

        self::assertSame(InvalidPlacementReason::NO_ENTRANCE, $reason);
    }

    public function testPositionIsAlreadyOccupied() : void
    {
        $dungeon = DungeonFactory::withTunnelWest();

        $reason = $this->placementReason(fn () => $dungeon->placeTile(new Position(0,0), Direction::West, new TunnelTile([Direction::East]), new FakeTokenBag()));

        self::assertSame(InvalidPlacementReason::OCCUPIED, $reason);
    }

    public function testPlacementFromNonExistentPosition(): void
    {
        $reason = $this->placementReason(fn () => DungeonFactory::dungeon()->placeTile(new Position(99, 99), Direction::West, new TunnelTile([Direction::East]), new FakeTokenBag()));

        self::assertSame(InvalidPlacementReason::NOT_FOUND, $reason);
    }

    public function testRoomTileDrawsAToken(): void
    {
        $dungeon = DungeonFactory::dungeon();

        $dungeon->placeTile(new Position(0, 0), Direction::West, new RoomTile([Direction::East]), new FakeTokenBag());

        self::assertEquals(new MonsterToken(10), $dungeon->tokenAt(new Position(-1, 0)));
    }

    public function testTunnelTileDoesNotDrawAToken(): void
    {
        self::assertSame(0, DungeonFactory::withTunnelWest()->tokenCount());
    }

    public function testStepIntoUnexploredPlacesATileAndDrawsAToken(): void
    {
        $dungeon = DungeonFactory::dungeon();

        $step = $dungeon->step(new Position(0, 0), Direction::West, new FakeTileDeck(), new FakeTokenBag());

        self::assertEquals(new Position(0, 0), $step->from);
        self::assertEquals(new Position(-1, 0), $step->to);
        self::assertNotNull($step->tilePlaced);
        self::assertEquals(new MonsterToken(10), $step->tokenPlaced);
        self::assertTrue($step->startedCombat);
        self::assertTrue($dungeon->hasTile(new Position(-1, 0)));
    }

    public function testStepThroughAWallIsBlocked(): void
    {
        $this->expectException(InvalidMovementException::class);

        DungeonFactory::dungeon()->step(new Position(0, 0), Direction::East, new FakeTileDeck(), new FakeTokenBag());
    }

    public function testStepIntoAnExploredTileDoesNotPlaceAnything(): void
    {
        $step = DungeonFactory::withTunnelWest()->step(new Position(0, 0), Direction::West, new FakeTileDeck(), new FakeTokenBag());

        self::assertNull($step->tilePlaced);
        self::assertNull($step->tokenPlaced);
        self::assertFalse($step->startedCombat);
    }

    public function testStepOntoAnExistingMonsterStartsCombatButReportsNoNewToken(): void
    {
        $dungeon = DungeonFactory::withTunnelWest(new MonsterToken(5));

        $step = $dungeon->step(new Position(0, 0), Direction::West, new FakeTileDeck, new FakeTokenBag());

        self::assertTrue($step->startedCombat);
        self::assertNull($step->tokenPlaced);
    }

    public function testStepOntoATreasureDoesNotStartCombat(): void
    {
        $dungeon = DungeonFactory::withTunnelWest(new TreasureToken(3));

        $step = $dungeon->step(new Position(0, 0), Direction::West, new FakeTileDeck(), new FakeTokenBag());

        self::assertFalse($step->startedCombat);
    }

    public function testTileThatDoesNotFitGoesBackToTheDeck(): void
    {
        $deck = new FakeReturnableTileDeck();

        try {
            DungeonFactory::dungeon()->step(new Position(0, 0), Direction::West, $deck, new FakeTokenBag());
            self::fail('Mala vyhodiť InvalidMovementException');
        } catch (InvalidMovementException) {
            self::assertCount(1, $deck->returned);
        }
    }

    public function testSnapshotRoundTrip(): void
    {
        $dungeon = DungeonFactory::withTunnelWest(new MonsterToken(5));

        self::assertEquals($dungeon, Dungeon::reconstitute($dungeon->snapshot()));
    }

    private function placementReason(callable $action): InvalidPlacementReason
    {
        try {
            $action();
        } catch (InvalidPlacementException $e) {
            return $e->getReason();
        }

        self::fail("Mala vyhodiť InvalidPlacementException.");
    }
}
