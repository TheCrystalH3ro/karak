<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon;

use UnexpectedValueException;

enum Direction
{
    case North;
    case East;
    case South;
    case West;

    function opposite() : self
    {
        return match ($this)
        {
            self::North => self::South,
            self::East => self::West,
            self::South => self::North,
            self::West => self::East
        };
    }

    function toString() : string
    {
        return $this->name;
    }

    static function fromString(string $key) : self
    {
        return match ($key)
        {
            "North" => self::North,
            "East" => self::East,
            "South" => self::South,
            "West" => self::West,
            default => throw new UnexpectedValueException()
        };
    }

    public static function names(): array
    {
        return array_map(fn(self $d) => $d->name, self::cases());
    }
}
