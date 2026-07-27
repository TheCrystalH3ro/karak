<?php

declare(strict_types=1);

namespace App\Entity\Items;

use App\Entity\Item;
use Override;

final readonly class Weapon implements Item
{
    public function __construct(
        private int $bonus
    ) {
    }

    public function getBonus() : int
    {
        return $this->bonus;
    }

    #[Override]
    public function getTypeName(): string
    {
        return 'weapon';
    }

    #[Override]
    public function serialize(): array
    {
        return [
            'type' => $this->getTypeName(),
            'bonus' => $this->bonus
        ];
    }
}
