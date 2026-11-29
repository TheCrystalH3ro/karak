<?php

declare(strict_types=1);

namespace App\Game;

use App\Enums\ItemType;

final readonly class ItemSlot
{
    public function __construct(public ItemType $type, public int $index){}
}
