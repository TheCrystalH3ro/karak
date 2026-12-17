<?php

declare(strict_types=1);

namespace App\Game\Application\Port;

use App\Game\Application\Command\ActionCommand;

interface CommandBus
{
    public function dispatch(ActionCommand $command): void;
}
