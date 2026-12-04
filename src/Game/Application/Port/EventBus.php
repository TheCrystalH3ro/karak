<?php

declare(strict_types=1);

namespace App\Game\Application\Port;

use App\Events\GameEvent;

interface EventBus
{
    public function dispatch(GameEvent $event): void;
}
