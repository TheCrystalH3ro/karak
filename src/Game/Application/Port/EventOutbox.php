<?php

declare(strict_types=1);

namespace App\Game\Application\Port;

use App\Events\GameEvent;

interface EventOutbox
{
    public function append(GameEvent $event): void;
}
