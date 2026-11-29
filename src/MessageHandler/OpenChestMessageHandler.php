<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\Command\OpenChestCommand;
use App\Service\ProcessOpenChestService;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class OpenChestMessageHandler extends LockingActionHandler
{
    public function __construct(private readonly ProcessOpenChestService $service, LockFactory $lockFactory)
    {
        parent::__construct($lockFactory);
    }

    public function __invoke(OpenChestCommand $command): void
    {
        $this->runLocked($command, $this->service);
    }
}
