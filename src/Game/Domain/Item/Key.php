<?php

declare(strict_types=1);

namespace App\Game\Domain\Item;

use Override;

final readonly class Key implements Item
{
    #[Override]
    public function typeName(): string
    {
        return 'key';
    }

    #[Override]
    public function serialize(): array
    {
        return [
            'type' => $this->typeName()
        ];
    }
}
