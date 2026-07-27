<?php

declare(strict_types=1);

namespace App\Entity\Items;

use App\Entity\Item;
use Override;

final readonly class Key implements Item
{
    #[Override]
    public function getTypeName(): string
    {
        return 'key';
    }

    #[Override]
    public function serialize(): array
    {
        return [
            'type' => $this->getTypeName()
        ];
    }
}
