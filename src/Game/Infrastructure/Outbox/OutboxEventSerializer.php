<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Outbox;

use App\Game\Application\Event\GameEvent;

interface OutboxEventSerializer
{
    public function serialize(GameEvent $event): string;
    public function deserialize(string $body): GameEvent;
}
