<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Events\CombatResultEvent;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class PublishCombatResultHandler extends EventPublisher
{
    public function __invoke(CombatResultEvent $event) : void
    {
        $this->publish($event);
    }
}
