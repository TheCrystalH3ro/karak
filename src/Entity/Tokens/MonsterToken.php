<?php

declare(strict_types=1);

namespace App\Entity\Tokens;

use App\Entity\Token;
use App\Signals\MonsterCombatSignal;
use App\Signals\TokenActionSignal;
use Override;

readonly class MonsterToken implements Token
{
    public function __construct(
        private readonly int $strength
    )
    {}

    public function getStrength() : int
    {
        return $this->strength;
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
            "strength" => $this->strength
        ];
    }
}
