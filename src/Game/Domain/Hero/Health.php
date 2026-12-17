<?php

declare(strict_types=1);

namespace App\Game\Domain\Hero;

use InvalidArgumentException;

final readonly class Health
{
    public const MAX = 5;

    private function __construct(public int $value, public int $max)
    {
        if ($max < 1 || $value < 0 || $value > $max)
            throw new InvalidArgumentException("Zdravie $value z $max je neplatné.");
    }

    public static function full(int $max = self::MAX): self
    {
        return new self($max, $max);
    }

    public static function of(int $value, int $max = self::MAX): self
    {
        return new self($value, $max);
    }

    public function decrease(int $by = 1): self
    {
        return new self(max(0, $this->value - $by), $this->max);
    }

    public function increase(int $by = 1): self
    {
        return new self(min($this->max, $this->value + $by), $this->max);
    }

    public function healFully(): self
    {
        return new self($this->max, $this->max);
    }

    public function isZero(): bool
    {
        return $this->value === 0;
    }
}
