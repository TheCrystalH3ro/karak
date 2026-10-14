<?php

declare(strict_types=1);

namespace App\Game\Random;

use App\Enums\Direction;
use App\Entity\DungeonTile;
use App\Entity\Tiles\RoomTile;
use App\Entity\Tiles\TunnelTile;
use App\Game\TileBag;
use Override;
use Random\Randomizer;

final readonly class RandomTileBag implements TileBag
{
    private const EXTRA_EXIT_CHANCE = 50;
    private const ROOM_CHANCE = 50;

    public function __construct(private Randomizer $randomizer)
    {
    }

    #[Override]
    public function draw(Direction $opening): DungeonTile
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
    public function return(DungeonTile $tile): void
    {
    }

    private function chance(int $percent): bool
    {
        return $this->randomizer->getInt(1, 100) <= $percent;
    }
}
