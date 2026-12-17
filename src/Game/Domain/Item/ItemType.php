<?php

declare(strict_types=1);

namespace App\Game\Domain\Item;

use UnexpectedValueException;

enum ItemType
{
    case Weapons;
    case Scrolls;
    case Keys;
    case Treasures;

    function toString() : string
    {
        return strtolower($this->name);
    }

    public static function fromString(string $key): self
    {
        foreach (self::cases() as $case)
            if ($case->toString() === $key)
                return $case;

        throw new UnexpectedValueException("Unknown item type: $key");
    }
}
