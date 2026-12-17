<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon\Tokens;

use App\Game\Domain\Dungeon\Signal\TokenActionSignal;
use App\Game\Domain\Dungeon\Token;
use App\Game\Domain\Item\Item;
use Override;

final readonly class ItemToken implements Token
{
    public function __construct(
        private Item $item
    ) {
    }

    public function item() : Item
    {
        return $this->item;
    }

    #[Override]
    public function typeName(): string
    {
        return 'item';
    }

    #[Override]
    public function serialize(): array
    {
        return [
            'type' => $this->typeName(),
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
