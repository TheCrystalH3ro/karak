<?php

declare(strict_types=1);

namespace App\Tests\Game;

use App\Manager\DungeonManager;
use App\Common\Position;
use App\Entity\Tiles\RoomTile;
use App\Entity\Tiles\TunnelTile;
use App\Entity\Tokens\MonsterToken;
use App\Enums\Direction;
use App\Exceptions\InvalidPlacementException;
use App\Exceptions\Reason\InvalidPlacementReason;
use App\Game\FakeTokenBag;
use App\Tests\Factory\DungeonFactory;
use PHPUnit\Framework\TestCase;

final class DungeonTest extends TestCase
{
    private function prepareDungeon() : DungeonManager
    {
        $dungeon = DungeonFactory::createDungeonManager();

        return $dungeon;
    }

    public function testStartTile() : void
    {
        $tokenBag = new FakeTokenBag();

        $dungeon = new DungeonManager([], [], $tokenBag);

        $exits = [
            Direction::North
        ];

        $startTile = new TunnelTile($exits);

        $dungeon->placeStartTile($startTile);

        self::assertEquals($startTile, $dungeon->getTile(new Position(0, 0)));
    }

    public function testPlacement() : void
    {
        $dungeon = $this->prepareDungeon();

        $newTile = new TunnelTile([
            Direction::East
        ]);

        $dungeon->placeTile(new Position(0, 0), Direction::West, $newTile);

        self::assertEquals($newTile, $dungeon->getTile(new Position(-1, 0)));
    }

    public function testNoExitFromCurrentTile() : void
    {
        $dungeon = $this->prepareDungeon();

        $newTile = new TunnelTile([
            Direction::West
        ]);

        $this->expectException(InvalidPlacementException::class);

        try {
            $dungeon->placeTile(new Position(0, 0), Direction::East, $newTile);
        } catch(InvalidPlacementException $e) {
            self::assertEquals(InvalidPlacementReason::NO_EXIT, $e->getReason());
            throw $e;
        }
    }

    public function testNoEntranceForNewTile() : void
    {
        $dungeon = $this->prepareDungeon();

        $newTile = new TunnelTile([
            Direction::South
        ]);

        $this->expectException(InvalidPlacementException::class);

        try {
            $dungeon->placeTile(new Position(0, 0), Direction::West, $newTile);
        } catch(InvalidPlacementException $e) {
            self::assertEquals(InvalidPlacementReason::NO_ENTRANCE, $e->getReason());
            throw $e;
        }
    }

    public function testPositionIsAlreadyOccupied() : void
    {
        $dungeon = $this->prepareDungeon();

        $newTile = new TunnelTile([
            Direction::East
        ]);

        $dungeon->placeTile(new Position(0, 0), Direction::West, $newTile);

        $this->expectException(InvalidPlacementException::class);

        try {
            $dungeon->placeTile(new Position(0, 0), Direction::West, $newTile);
        } catch(InvalidPlacementException $e) {
            self::assertEquals(InvalidPlacementReason::OCCUPIED, $e->getReason());
            throw $e;
        }
    }

    public function testPlacementFromNonExistentPosition(): void
    {
        $dungeon = $this->prepareDungeon();

        $newTile = new TunnelTile([
            Direction::East
        ]);

        $this->expectException(InvalidPlacementException::class);

        try {
            $dungeon->placeTile(new Position(99, 99), Direction::West, $newTile);
        } catch(InvalidPlacementException $e) {
            self::assertEquals(InvalidPlacementReason::NOT_FOUND, $e->getReason());
            throw $e;
        }
    }

    public function testTokenWasPlacedOnRoomTile(): void
    {
        $dungeon = $this->prepareDungeon();

        $newTile = new RoomTile([
            Direction::East
        ]);

        $dungeon->placeTile(new Position(0, 0), Direction::West, $newTile);

        self::assertEquals(new MonsterToken(10), $dungeon->getTokenAt(new Position(-1, 0)));
    }

    public function testTokenWasNotPlacedOnTunnelTile(): void
    {
        $dungeon = $this->prepareDungeon();

        $newTile = new TunnelTile([
            Direction::East
        ]);

        $dungeon->placeTile(new Position(0, 0), Direction::West, $newTile);

        self::assertEquals(0, $dungeon->getTokenCount());
    }
}
