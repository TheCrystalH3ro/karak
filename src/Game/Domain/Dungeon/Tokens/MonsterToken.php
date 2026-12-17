<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon\Tokens;

use App\Game\Domain\Combat\Strength;
use App\Game\Domain\Dungeon\Signal\MonsterCombatSignal;
use App\Game\Domain\Dungeon\Token;
use App\Game\Domain\Item\Item;
use App\Game\Domain\Dungeon\Signal\TokenActionSignal;
use Override;

readonly class MonsterToken implements Token
{
    private Strength $strength;

    public function __construct(int $strength, private ?Item $drop = null)
    {
        $this->strength = Strength::of($strength);
    }

    public function strength() : Strength
    {
        return $this->strength;
    }

    public function drop() : ?Item
    {
        return $this->drop;
    }

    #[Override]
    public function onTokenCollision(): ?TokenActionSignal
    {
        return new MonsterCombatSignal($this);
    }

    #[Override]
    public function typeName(): string
    {
        return "monster";
    }

    #[Override]
    public function serialize(): array
    {
        return [
            "type" => $this->typeName(),
            "strength" => $this->strength->value,
            "drop" => $this->drop?->serialize()
        ];
    }

    #[Override]
    public function toPublicArray(): array
    {
        return [
            "type" => $this->typeName(),
            "strength" => $this->strength->value
        ];
    }
}
