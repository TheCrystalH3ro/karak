<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Fake;

use App\Game\Domain\Dungeon\Token;
use App\Game\Domain\Dungeon\TokenBag;
use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use Override;

readonly class FakeTokenBag implements TokenBag
{
    #[Override]
    public function draw(): Token
    {
        return new MonsterToken(10);
    }
}
