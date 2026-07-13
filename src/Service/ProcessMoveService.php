<?php

declare(strict_types=1);

namespace App\Service;

use App\Exceptions\InvalidMovementException;
use App\Factory\DungeonServiceFactory;
use App\Message\Command\MoveCommand;
use App\Repository\GameSessionRepositoryInterface;
use App\Repository\HeroRepositoryInterface;
use App\Serializer\DungeonSerializer;

final class ProcessMoveService
{
    public function __construct(
        private readonly GameSessionRepositoryInterface $gameSessionRepository,
        private readonly HeroRepositoryInterface $heroRepository,
        private readonly DungeonServiceFactory $dungeonServiceFactory,
        private readonly DungeonSerializer $serializer
    ) {
    }

    public function execute(MoveCommand $command) : void
    {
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
            $dungeonService->movePlayer($hero, $command->direction);
        } catch (InvalidMovementException $e) {
            return;
        }

        $heroRecord->updateFromHero($hero);

        $gameSession->advanceTurn();

        $updatedRecord = $dungeonService->createDungeonRecord();
        $dungeonState = $this->serializer->serialize($updatedRecord);

        $gameSession->updateDungeonState($dungeonState);

        $this->gameSessionRepository->save($gameSession);
        $this->heroRepository->save($heroRecord);
    }
}
