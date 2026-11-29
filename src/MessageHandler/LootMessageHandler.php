<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\Command\ResolveLootCommand;
use App\Service\ProcessLootChoiceService;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class LootMessageHandler extends LockingActionHandler
{
    public function __construct(
        private readonly ProcessLootChoiceService $service,
        LockFactory $lockFactory)
    {
        parent::__construct($lockFactory);
    }

    public function __invoke(ResolveLootCommand $command) : void
    {
        $this->runLocked($command, $this->service);
    }
}
