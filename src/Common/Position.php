<?php

declare(strict_types=1);

namespace App\Common;

use App\Enums\Direction;
use InvalidArgumentException;

readonly class Position
{
    public function __construct(
        private int $x,
        private int $y
    )
    {}

    public function getX() : int
    {
        return $this->x;
    }

    public function getY() : int
    {
        return $this->y;
    }

    public function neighbor(Direction $direction) : self
    {
        $x = $this->x;
        $y = $this->y;

        switch($direction)
        {
            case Direction::North:
                $y += 1;
                break;
            case Direction::East:
                $x += 1;
                break;
            case Direction::South:
                $y -= 1;
                break;
            case Direction::West:
                $x -= 1;
                break;
        }

        return new Position($x, $y);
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
