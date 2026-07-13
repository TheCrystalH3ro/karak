<?php

declare(strict_types=1);

namespace App\Game;

use App\Entity\DungeonTile;
use App\Enums\Direction;

interface TileBag
{
    public function draw(Direction $opening) : DungeonTile;
    public function return(DungeonTile $tile) : void;
}