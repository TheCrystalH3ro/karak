<?php

declare(strict_types=1);

namespace App\Entity\Tokens;

use App\Entity\Token;
use App\Signals\TokenActionSignal;
use Override;

readonly class TreasureToken implements Token
{
    public function __construct(
        private readonly int $value
    )
    {}

    public function getValue() : int
    {
        return $this->value;
    }

    #[Override]
    public function onTokenCollision(): ?TokenActionSignal
    {
        return null;
    }

    #[Override]
    public function getTypeName(): string
    {
        return "treasure";
    }

    #[Override]
    public function serialize(): array
    {
        return [
            "type" => $this->getTypeName(),
            "value" => $this->value
        ];
    }

    #[Override]
    public function toPublicArray(): array
    {
        return [
            "type" => $this->getTypeName()
        ];
    }
}
