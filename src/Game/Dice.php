<?php

declare(strict_types=1);

namespace App\Game;

interface Dice
{
    public function roll() : int;
}