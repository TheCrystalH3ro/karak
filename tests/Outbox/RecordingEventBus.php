<?php

declare(strict_types=1);

namespace App\Tests\Outbox;

use App\Game\Application\Event\GameEvent;
use App\Game\Application\Port\EventBus;
use Override;

final class RecordingEventBus implements EventBus
{
    /** @var list<GameEvent> */
    public array $dispatched = [];

    /** @var (\Closure(GameEvent): bool)|null */
    public ?\Closure $failWhen = null;

    #[Override]
    public function dispatch(GameEvent $event): void
    {
        if ($this->failWhen !== null && ($this->failWhen)($event))
            throw new \RuntimeException('bus down');

        $this->dispatched[] = $event;
    }
}
