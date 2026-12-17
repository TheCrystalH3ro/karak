<?php

namespace App\Game\Infrastructure\Fake;

use App\Game\Application\Command\ActionCommand;
use App\Game\Application\Port\CommandBus;
use Override;

final class RecordingCommandBus implements CommandBus
{
    /** @var list<ActionCommand> */
    public array $dispatched = [];

    #[Override]
    public function dispatch(ActionCommand $command): void
    {
        $this->dispatched[] = $command;
    }
}
