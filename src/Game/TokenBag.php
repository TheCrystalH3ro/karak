<?php

declare(strict_types=1);

namespace App\Game;

use App\Entity\Token;

interface TokenBag
{
    public function draw() : Token;
}