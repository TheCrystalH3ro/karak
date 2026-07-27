<?php

declare(strict_types=1);

namespace App\Entity\Items;

use App\Entity\Item;
use Override;

final readonly class Treasure implements Item
{
    public function __construct(
        private int $value
    ) {
    }

    public function getValue() : int
    {
        return $this->value;
    }

    #[Override]
    public function getTypeName(): string
    {
        return 'treasure';
    }

    #[Override]
    public function serialize(): array
    {
        return [
            'type' => $this->getTypeName(),
            'value' => $this->value
        ];
    }
}
