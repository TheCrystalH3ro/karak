<?php

declare(strict_types=1);

namespace App\Entity\Tokens;

use App\Entity\Item;
use App\Entity\Token;
use App\Signals\TokenActionSignal;
use Override;

final readonly class ItemToken implements Token
{
    public function __construct(
        private Item $item
    ) {
    }

    public function getItem() : Item
    {
        return $this->item;
    }

    #[Override]
    public function getTypeName(): string
    {
        return 'item';
    }

    #[Override]
    public function serialize(): array
    {
        return [
            'type' => $this->getTypeName(),
            'item' => $this->item->serialize()
        ];
    }

    #[Override]
    public function onTokenCollision(): ?TokenActionSignal
    {
        return null;
    }

    #[Override]
    public function toPublicArray(): array
    {
        return $this->serialize();
    }
}
