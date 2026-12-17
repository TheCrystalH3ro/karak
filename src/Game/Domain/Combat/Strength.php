<?php

declare(strict_types=1);

namespace App\Game\Domain\Combat;

use InvalidArgumentException;

final readonly class Strength
{
    private function __construct(public int $value)
    {
        if ($value < 1)
            throw new InvalidArgumentException("Sila musí byť aspoň 1.");
    }

    public static function of(int $value): self
    {
        return new self($value);
    }

    public function outcomeFor(int $damage): CombatResult
    {
        return match ($damage <=> $this->value)
        {
            1 => CombatResult::VICTORY,
            0 => CombatResult::DRAW,
            -1 => CombatResult::DEFEAT
        };
    }
}
