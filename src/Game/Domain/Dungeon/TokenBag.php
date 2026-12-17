<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon;

interface TokenBag
{
    public function draw() : Token;
}
