<?php

declare(strict_types=1);

namespace App\ReadModel;

use App\Entity\Inventory;
use App\Entity\Item;
use App\Enums\ItemType;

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
                $inventory->getItems($type)
            );
        }

        return [
            'inventory' => $groups,
            'treasure' => $inventory->treasureTotal()
        ];
    }
}
