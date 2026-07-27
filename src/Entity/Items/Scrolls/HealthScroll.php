<?php

declare(strict_types=1);

namespace App\Entity\Items\Scrolls;

use App\Entity\Hero;
use App\Entity\Items\Scroll;
use Override;

final readonly class HealthScroll extends Scroll
{
    #[Override]
    public function applyEffect(Hero $player): void
    {
        $player->increaseHealth();
    }

    #[Override]
    public function getTypeName(): string
    {
        return "scroll-health";
    }
}
