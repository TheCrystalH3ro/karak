<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon\Signal;

use App\Game\Domain\Dungeon\Tokens\MonsterToken;

readonly class MonsterCombatSignal implements TokenActionSignal
{
    public function __construct(
        private readonly MonsterToken $monster
    )
    {}

    public function getMonster() : MonsterToken
    {
        return $this->monster;
    }
}
