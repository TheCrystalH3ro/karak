<?php

declare(strict_types=1);

namespace App\Game\Domain\Item\Scrolls;

use App\Game\Domain\Hero\Hero;
use App\Game\Domain\Item\Scroll;
use Override;

final readonly class DamageScroll extends Scroll
{
    #[Override]
    public function applyEffect(Hero $player) : void
    {

    }

    #[Override]
    public function typeName(): string
    {
        return "scroll-damage";
    }
}
