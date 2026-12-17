<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon;

interface TileDeck
{
    public function draw(Direction $opening) : Tile;
    public function return(Tile $tile) : void;
}
