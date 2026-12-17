<?php

declare(strict_types=1);

namespace App\Game\Application\Port;

use App\Game\Application\Event\GameEvent;

interface EventBus
{
    public function dispatch(GameEvent $event): void;
}
