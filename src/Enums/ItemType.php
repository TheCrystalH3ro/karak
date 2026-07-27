<?php

declare(strict_types=1);

namespace App\Enums;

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
}
