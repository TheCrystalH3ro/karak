<?php

namespace App\Game\Infrastructure\Random;

use App\Game\Domain\Dungeon\Token;
use App\Game\Domain\Dungeon\TokenBag;
use App\Game\Domain\Dungeon\Tokens\EmptyToken;
use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use App\Game\Domain\Dungeon\Tokens\TreasureToken;
use App\Game\Domain\Item\Key;
use App\Game\Domain\Item\Scrolls\DamageScroll;
use App\Game\Domain\Item\Scrolls\HealthScroll;
use App\Game\Domain\Item\Treasure;
use App\Game\Domain\Item\Weapon;
use Override;
use Random\Randomizer;

final readonly class CatalogTokenBag implements TokenBag
{
    private const MONSTER_CHANCE = 55;
    private const CHEST_CHANCE = 25;

    public function __construct(private Randomizer $randomizer)
    {
    }

    private function catalogue(): array
    {
        return [
            new MonsterDefinition(3, new HealthScroll()),
            new MonsterDefinition(4, new Treasure(1)),
            new MonsterDefinition(5, new Key()),
            new MonsterDefinition(7, new Weapon(1)),
            new MonsterDefinition(8, new DamageScroll()),
            new MonsterDefinition(9, new Treasure(3)),
            new MonsterDefinition(11, new Weapon(2)),
            new MonsterDefinition(12, new Treasure(5)),
        ];
    }

    #[Override]
    public function draw(): Token
    {
        $roll = $this->randomizer->getInt(1, 100);

        if ($roll <= self::MONSTER_CHANCE)
        {
            $catalogue = $this->catalogue();
            $definition = $catalogue[$this->randomizer->getInt(0, count($catalogue) - 1)];

            return new MonsterToken($definition->strength, $definition->drop);
        }

        if ($roll <= self::MONSTER_CHANCE + self::CHEST_CHANCE)
            return new TreasureToken($this->randomizer->getInt(1, 5));

        return new EmptyToken();
    }
}
