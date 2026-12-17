<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Random;

use App\Game\Domain\Combat\Dice;
use App\Game\Domain\Combat\DiceRoll;
use Override;
use Random\Randomizer;

final readonly class RandomDice implements Dice
{
    public function __construct(private Randomizer $randomizer)
    {
    }

    #[Override]
    public function roll(): DiceRoll
    {
        return DiceRoll::of($this->randomizer->getInt(DiceRoll::MIN, DiceRoll::MAX));
    }
}
