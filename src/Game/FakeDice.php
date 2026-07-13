<?php

declare(strict_types=1);

namespace App\Game;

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
    public function roll(): int
    {
        $this->rollCount++;
        return $this->throw;
    }

    public function getRollCount() : int
    {
        return $this->rollCount;
    }
}