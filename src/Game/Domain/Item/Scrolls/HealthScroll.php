<?php

declare(strict_types=1);

namespace App\Game\Domain\Item\Scrolls;

use App\Game\Domain\Hero\Hero;
use App\Game\Domain\Item\Scroll;
use Override;

final readonly class HealthScroll extends Scroll
{
    #[Override]
    public function applyEffect(Hero $player): void
    {
        $player->heal();
    }

    #[Override]
    public function typeName(): string
    {
        return "scroll-health";
    }
}
