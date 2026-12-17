<?php

declare(strict_types=1);

namespace App\Game\Domain;

use InvalidArgumentException;

final readonly class PlayerId
{
    public function __construct(public int $value)
    {
        if ($value < 1)
            throw new InvalidArgumentException("PlayerId musí byť kladné číslo.");
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
