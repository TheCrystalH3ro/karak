<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Fake;

use App\Game\Domain\Combat\Dice;
use App\Game\Domain\Combat\DiceRoll;
use Override;

class FakeDice implements Dice
{
    private int $rollCount = 0;
    private int $throw = 6;

    public function setThrow(int $throw) : void
    {
        $this->throw = $throw;
    }

    #[Override]
    public function roll(): DiceRoll
    {
        $this->rollCount++;

        return DiceRoll::of($this->throw);
    }

    public function rollCount() : int
    {
        return $this->rollCount;
    }
}
