<?php

declare(strict_types=1);

namespace App\Game\Domain\Item;

use Override;

final readonly class Weapon implements Item
{
    public function __construct(
        private int $bonus
    ) {
    }

    public function bonus() : int
    {
        return $this->bonus;
    }

    #[Override]
    public function typeName(): string
    {
        return 'weapon';
    }

    #[Override]
    public function serialize(): array
    {
        return [
            'type' => $this->typeName(),
            'bonus' => $this->bonus
        ];
    }
}
