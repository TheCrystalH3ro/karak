<?php

declare(strict_types=1);

namespace App\Game\Domain\Item;

use App\Game\Domain\Hero\Hero;
use Override;

abstract readonly class Scroll implements Item
{
    abstract public function applyEffect(Hero $player) : void;

    #[Override]
    public function serialize(): array
    {
        return [
            'type' => $this->typeName(),
        ];
    }
}
