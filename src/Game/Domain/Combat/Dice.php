<?php

declare(strict_types=1);

namespace App\Game\Domain\Combat;

interface Dice
{
    public function roll() : DiceRoll;
}
