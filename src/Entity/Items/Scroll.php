<?php

declare(strict_types=1);

namespace App\Entity\Items;

use App\Entity\Hero;
use App\Entity\Item;
use Override;

abstract readonly class Scroll implements Item
{
    abstract public function applyEffect(Hero $player) : void;

    #[Override]
    public function serialize(): array
    {
        return [
            'type' => $this->getTypeName(),
        ];
    }
}
