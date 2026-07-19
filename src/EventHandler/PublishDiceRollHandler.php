<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Events\DiceRollEvent;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class PublishDiceRollHandler extends EventPublisher
{
    public function __invoke(DiceRollEvent $event) : void
    {
        $this->publish($event);
    }
}
