<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Outbox;

use App\Game\Application\Event\GameEvent;
use Override;

final class PhpOutboxEventSerializer implements OutboxEventSerializer
{
    #[Override]
    public function serialize(GameEvent $event): string
    {
        return base64_encode(serialize($event));
    }

    #[Override]
    public function deserialize(string $body): GameEvent
    {
        $decoded = base64_decode($body, true);

        if ($decoded === false)
            throw new \UnexpectedValueException('Outbox nie je base64.');

        $event = @unserialize($decoded);

        if (!($event instanceof GameEvent))
            throw new \UnexpectedValueException('Outbox riadok neobsahuje GameEvent.');

        return $event;
    }
}
