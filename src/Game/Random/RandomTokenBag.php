<?php

declare(strict_types=1);

namespace App\Game\Random;

use App\Entity\Token;
use App\Entity\Tokens\EmptyToken;
use App\Entity\Tokens\MonsterToken;
use App\Entity\Tokens\TreasureToken;
use App\Game\TokenBag;
use Override;
use Random\Randomizer;

final readonly class RandomTokenBag implements TokenBag
{
    private const MONSTER_CHANCE = 50;
    private const TREASURE_CHANCE = 30;
    private const MONSTER_MIN_STRENGTH = 3;
    private const MONSTER_MAX_STRENGTH = 12;
    private const TREASURE_MIN_VALUE = 1;
    private const TREASURE_MAX_VALUE = 5;

    public function __construct(private Randomizer $randomizer)
    {
    }

    #[Override]
    public function draw(): Token
    {
        $roll = $this->randomizer->getInt(1, 100);

        if ($roll <= self::MONSTER_CHANCE)
            return new MonsterToken($this->randomizer->getInt(self::MONSTER_MIN_STRENGTH, self::MONSTER_MAX_STRENGTH));

        if ($roll <= self::MONSTER_CHANCE + self::TREASURE_CHANCE)
            return new TreasureToken($this->randomizer->getInt(self::TREASURE_MIN_VALUE, self::TREASURE_MAX_VALUE));

        return new EmptyToken();
    }
}
