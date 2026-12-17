<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Random;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Tile;
use App\Game\Domain\Dungeon\TileDeck;
use App\Game\Domain\Dungeon\Tiles\RoomTile;
use App\Game\Domain\Dungeon\Tiles\TunnelTile;
use Override;
use Random\Randomizer;

final readonly class RandomTileDeck implements TileDeck
{
    private const EXTRA_EXIT_CHANCE = 50;
    private const ROOM_CHANCE = 50;

    public function __construct(private Randomizer $randomizer)
    {
    }

    #[Override]
    public function draw(Direction $opening): Tile
    {
        $exits = [$opening];

        foreach (Direction::cases() as $direction)
        {
            if ($direction !== $opening && $this->chance(self::EXTRA_EXIT_CHANCE))
                $exits[] = $direction;
        }

        return $this->chance(self::ROOM_CHANCE) ? new RoomTile($exits) : new TunnelTile($exits);
    }

    #[Override]
    public function return(Tile $tile): void
    {
    }

    private function chance(int $percent): bool
    {
        return $this->randomizer->getInt(1, 100) <= $percent;
    }
}
