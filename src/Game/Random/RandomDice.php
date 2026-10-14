<?php

declare(strict_types=1);

namespace App\Game\Random;

use App\Game\Dice;
use Override;
use Random\Randomizer;

final readonly class RandomDice implements Dice
{
    public function __construct(private Randomizer $randomizer)
    {
    }

    #[Override]
    public function roll(): int
    {
        return $this->randomizer->getInt(1, 6);
    }
}
