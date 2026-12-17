<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon;

use InvalidArgumentException;

readonly class Position
{
    public function __construct(
        public int $x,
        public int $y
    )
    {}

    public function neighbor(Direction $direction) : self
    {
        return match ($direction)
        {
            Direction::North => new self($this->x, $this->y + 1),
            Direction::East => new self($this->x + 1, $this->y),
            Direction::South => new self($this->x, $this->y - 1),
            Direction::West => new self($this->x - 1, $this->y),
        };
    }

    public function equals(self $other): bool
    {
        return $this->x === $other->x && $this->y === $other->y;
    }

    public function __toString()
    {
        return "X" . $this->x . "Y" . $this->y;
    }

    public static function fromString(string $value) : self
    {
        if (!preg_match('/^X(-?\d+)Y(-?\d+)$/', $value, $matches))
            throw new InvalidArgumentException();

        return new self((int) $matches[1], (int) $matches[2]);
    }

    public function toArray(): array
    {
        return ["x" => $this->x, "y" => $this->y];
    }
}
