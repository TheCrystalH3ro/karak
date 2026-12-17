<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon\Tokens;

use App\Game\Domain\Dungeon\Token;
use App\Game\Domain\Dungeon\Signal\TokenActionSignal;
use Override;

readonly class TreasureToken implements Token
{
    public function __construct(
        private readonly int $value
    )
    {}

    public function value() : int
    {
        return $this->value;
    }

    #[Override]
    public function onTokenCollision(): ?TokenActionSignal
    {
        return null;
    }

    #[Override]
    public function typeName(): string
    {
        return "treasure";
    }

    #[Override]
    public function serialize(): array
    {
        return [
            "type" => $this->typeName(),
            "value" => $this->value
        ];
    }

    #[Override]
    public function toPublicArray(): array
    {
        return [
            "type" => $this->typeName()
        ];
    }
}
