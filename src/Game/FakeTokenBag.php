<?php

declare(strict_types=1);

namespace App\Game;

use App\Entity\Token;
use App\Entity\Tokens\MonsterToken;
use Override;

readonly class FakeTokenBag implements TokenBag
{
    #[Override]
    public function draw(): Token
    {
        return new MonsterToken(10);
    }
}