<?php

declare(strict_types=1);

namespace App\Game\Domain\Item;

use Override;

final readonly class Treasure implements Item
{
    public function __construct(
        private int $value
    ) {
    }

    public function value() : int
    {
        return $this->value;
    }

    #[Override]
    public function typeName(): string
    {
        return 'treasure';
    }

    #[Override]
    public function serialize(): array
    {
        return [
            'type' => $this->typeName(),
            'value' => $this->value
        ];
    }
}
