<?php

declare(strict_types=1);

namespace App\Game\Domain\Inventory;

use App\Game\Domain\Item\ItemType;
use InvalidArgumentException;

final readonly class InventorySlot
{
    public function __construct(public ItemType $type, public int $index)
    {
        if ($index < 0)
            throw new InvalidArgumentException('Index nesmie byť záporný.');
    }
}
