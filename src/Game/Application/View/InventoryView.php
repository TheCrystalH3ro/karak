<?php

declare(strict_types=1);

namespace App\Game\Application\View;

use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\Item\Item;
use App\Game\Domain\Item\ItemType;

final class InventoryView
{
    /** @return array{inventory: array<string, list<array>>, treasure: int} */
    public static function of(Inventory $inventory): array
    {
        $groups = [];

        foreach([ItemType::Weapons, ItemType::Scrolls, ItemType::Keys] as $type)
        {
            $groups[$type->toString()] = array_map(
                fn (Item $item) => $item->serialize(),
                $inventory->items($type)
            );
        }

        return [
            'inventory' => $groups,
            'treasure' => $inventory->treasureTotal()
        ];
    }
}
