<?php

declare(strict_types=1);

namespace App\Game\Domain;

use InvalidArgumentException;

final readonly class Version
{
    private function __construct(public int $value)
    {
        if ($value < 0)
            throw new InvalidArgumentException('Version nesmie byť záporná.');
    }

    public static function initial(): self
    {
        return new self(0);
    }

    public static function of(int $value): self
    {
        return new self($value);
    }

    public function next(): self
    {
        return new self($this->value + 1);
    }
}
