<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon\Tokens;

use App\Game\Domain\Dungeon\Token;
use App\Game\Domain\Dungeon\Signal\TokenActionSignal;
use Override;

readonly class EmptyToken implements Token
{
    #[Override]
    public function onTokenCollision(): ?TokenActionSignal
    {
        return null;
    }

    #[Override]
    public function typeName(): string
    {
        return "empty";
    }

    #[Override]
    public function serialize(): array
    {
        return [
            "type" => $this->typeName()
        ];
    }

    #[Override]
    public function toPublicArray(): array
    {
        return $this->serialize();
    }
}
