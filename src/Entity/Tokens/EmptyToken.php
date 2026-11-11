<?php

declare(strict_types=1);

namespace App\Entity\Tokens;

use App\Entity\Token;
use App\Signals\TokenActionSignal;
use Override;

readonly class EmptyToken implements Token
{
    #[Override]
    public function onTokenCollision(): ?TokenActionSignal
    {
        return null;
    }

    #[Override]
    public function getTypeName(): string
    {
        return "empty";
    }

    #[Override]
    public function serialize(): array
    {
        return [
            "type" => $this->getTypeName()
        ];
    }

    #[Override]
    public function toPublicArray(): array
    {
        return $this->serialize();
    }
}
