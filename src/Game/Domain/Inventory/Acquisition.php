<?php

declare(strict_types=1);

namespace App\Game\Domain\Inventory;

use App\Game\Domain\Item\Item;

final readonly class Acquisition
{
    public function __construct(
        public Inventory $inventory,
        public ?Item $left
    ) {
    }
}
