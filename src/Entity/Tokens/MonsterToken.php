<?php

declare(strict_types=1);

namespace App\Entity\Tokens;

use App\Entity\Item;
use App\Entity\Token;
use App\Signals\MonsterCombatSignal;
use App\Signals\TokenActionSignal;
use Override;

readonly class MonsterToken implements Token
{
    public function __construct(
        private readonly int $strength,
        private ?Item $drop = null
    )
    {}

    public function getStrength() : int
    {
        return $this->strength;
    }

    public function getDrop() : ?Item
    {
        return $this->drop;
    }

    #[Override]
    public function onTokenCollision(): ?TokenActionSignal
    {
        return new MonsterCombatSignal($this);
    }

    #[Override]
    public function getTypeName(): string
    {
        return "monster";
    }

    #[Override]
    public function serialize(): array
    {
        return [
            "type" => $this->getTypeName(),
            "strength" => $this->strength,
            "drop" => $this->drop?->serialize()
        ];
    }

    #[Override]
    public function toPublicArray(): array
    {
        return [
            "type" => $this->getTypeName(),
            "strength" => $this->strength
        ];
    }
}
