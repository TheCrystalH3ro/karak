<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Outbox;

use App\Events\GameEvent;
use App\Game\Application\Port\EventOutbox;

final class InMemoryEventOutbox implements EventOutbox
{
    /** @var list<GameEvent> */
    public array $events = [];

    public function append(GameEvent $event): void
    {
        $this->events[] = $event;
    }
}
