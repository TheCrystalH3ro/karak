<?php

declare(strict_types=1);

namespace App\Signals;

use App\Entity\Tokens\MonsterToken;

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