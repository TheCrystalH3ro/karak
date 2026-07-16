<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Models\ProcessedCommand;
use App\Events\PlayerMovedEvent;
use App\Exceptions\InvalidMovementException;
use App\Factory\DungeonServiceFactory;
use App\Message\Command\MoveCommand;
use App\Persistence\UnitOfWorkInterface;
use App\Repository\GameSessionRepositoryInterface;
use App\Repository\HeroRepositoryInterface;
use App\Repository\ProcessedCommandRepositoryInterface;
use App\Serializer\DungeonSerializer;
use Symfony\Component\Messenger\MessageBusInterface;

final class ProcessMoveService
{
    public function __construct(
        private readonly MessageBusInterface $bus,
        private readonly UnitOfWorkInterface $unitOfWork,
        private readonly ProcessedCommandRepositoryInterface $commandRepository,
        private readonly GameSessionRepositoryInterface $gameSessionRepository,
        private readonly HeroRepositoryInterface $heroRepository,
        private readonly DungeonServiceFactory $dungeonServiceFactory,
        private readonly DungeonSerializer $serializer
    ) {
    }

    public function execute(MoveCommand $command) : void
    {
        if ($this->commandRepository->get($command->commandId) !== null)
            return;

        $gameSession = $this->gameSessionRepository->get($command->sessionId);

        if ($gameSession === null)
            return;

        if ($gameSession->getActiveUserId() !== $command->userId)
            return;

        $heroRecord = $this->heroRepository->findByGameSessionAndUser($gameSession->getId(), $command->userId);

        if ($heroRecord == null)
            return;

        $dungeonService = $this->dungeonServiceFactory->createFor($gameSession);

        $hero = $heroRecord->toHero();

        try {
            $moveResult = $dungeonService->movePlayer($hero, $command->direction);
        } catch (InvalidMovementException $e) {
            return;
        }

        $heroRecord->updateFromHero($hero);

        if ($moveResult->endsTurn) {
            $gameSession->endTurnNow();
        } else {
            $gameSession->consumeMove();
        }

        $updatedRecord = $dungeonService->createDungeonRecord();
        $dungeonState = $this->serializer->serialize($updatedRecord);

        $gameSession->updateDungeonState($dungeonState);

        $this->gameSessionRepository->persist($gameSession);
        $this->heroRepository->persist($heroRecord);
        $this->commandRepository->persist(new ProcessedCommand($command->commandId));

        $this->unitOfWork->commit();

        $this->bus->dispatch(new PlayerMovedEvent(
                userId: $command->userId,
                sessionId: $command->sessionId,
                from: $moveResult->from,
                to: $moveResult->to,
                tilePlaced: $moveResult->tilePlaced,
                tokenPlaced: $moveResult->tokenPlaced
            )
        );
    }
}
