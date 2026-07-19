<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Models\GameSession;
use App\Entity\Models\HeroRecord;
use App\Entity\Models\ProcessedCommand;
use App\Factory\DungeonServiceFactory;
use App\Game\ActionResult;
use App\Message\Command\ActionCommand;
use App\Persistence\UnitOfWorkInterface;
use App\Repository\GameSessionRepositoryInterface;
use App\Repository\HeroRepositoryInterface;
use App\Repository\ProcessedCommandRepositoryInterface;
use App\Serializer\DungeonSerializer;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

abstract class AbstractGameActionService
{
    public function __construct(
        protected readonly MessageBusInterface $bus,
        protected readonly LoggerInterface $logger,
        private readonly DungeonServiceFactory $dungeonServiceFactory,
        private readonly DungeonSerializer $serializer,
        private readonly ProcessedCommandRepositoryInterface $commandRepository,
        private readonly GameSessionRepositoryInterface $gameSessionRepository,
        private readonly HeroRepositoryInterface $heroRepository,
        private readonly UnitOfWorkInterface $unitOfWork
    ) {
    }

    final public function execute(ActionCommand $command) : void
    {
        if ($this->commandRepository->get($command->commandId) !== null)
            return;

        $gameSession = $this->gameSessionRepository->get($command->sessionId);

        if ($gameSession === null)
            return;

        if ($gameSession->getActiveUserId() !== $command->userId)
            return;

        $heroRecord = $this->heroRepository->findByGameSessionAndUser($command->sessionId, $command->userId);

        if ($heroRecord === null)
            return;

        $dungeonService = $this->dungeonServiceFactory->createFor($gameSession);

        $result = $this->handle($command, $dungeonService, $gameSession, $heroRecord);

        if ($result === null)
            return;

        $this->gameSessionRepository->persist($gameSession);
        $this->heroRepository->persist($heroRecord);
        $this->commandRepository->persist(new ProcessedCommand($command->commandId));

        $this->unitOfWork->commit();

        $this->dispatchEvents($command, $result, $gameSession, $heroRecord);
    }

    protected function updateDungeon(GameSession $gameSession, DungeonService $dungeonService)
    {
        $updatedRecord = $dungeonService->createDungeonRecord();
        $dungeonState = $this->serializer->serialize($updatedRecord);

        $gameSession->updateDungeonState($dungeonState);
    }

    abstract protected function handle(ActionCommand $command, DungeonService $dungeonService, GameSession $gameSession, HeroRecord $heroRecord) : ?ActionResult;
    abstract protected function dispatchEvents(ActionCommand $command, ActionResult $result, GameSession $gameSession, HeroRecord $heroRecord) : void;
}
