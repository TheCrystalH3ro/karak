<?php

declare(strict_types=1);

namespace App\Game\Domain\Combat;

use InvalidArgumentException;

final readonly class DiceRoll
{
    public const MIN = 1;
    public const MAX = 6;

    private function __construct(public int $value)
    {
        if ($value < self::MIN || $value > self::MAX)
            throw new InvalidArgumentException("Hod kocky $value je mimo rozsahu " . self::MIN . " až " . self::MAX . ".");
    }

    public static function of(int $value): self
    {
        return new self($value);
    }
}
