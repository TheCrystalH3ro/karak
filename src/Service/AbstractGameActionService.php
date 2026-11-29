<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Hero;
use App\Entity\Models\GameSession;
use App\Entity\Models\ProcessedCommand;
use App\Enums\RejectionReason;
use App\Enums\TurnState;
use App\Events\CommandRejectedEvent;
use App\Events\GameEvent;
use App\Events\TurnChangedEvent;
use App\Factory\DungeonServiceFactory;
use App\Game\ActionResult;
use App\Game\Rejection;
use App\Message\Command\ActionCommand;
use App\Persistence\UnitOfWorkInterface;
use App\Repository\GameSessionRepositoryInterface;
use App\Repository\HeroRepositoryInterface;
use App\Repository\ProcessedCommandRepositoryInterface;
use App\Serializer\DungeonSerializer;
use App\Serializer\InventorySerializer;
use App\Serializer\ItemSerializer;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

abstract class AbstractGameActionService
{
    public function __construct(
        protected readonly MessageBusInterface $bus,
        protected readonly LoggerInterface $logger,
        protected readonly InventorySerializer $inventorySerializer,
        protected readonly ItemSerializer $itemSerializer,
        private readonly DungeonServiceFactory $dungeonServiceFactory,
        private readonly DungeonSerializer $dungeonSerializer,
        private readonly ProcessedCommandRepositoryInterface $commandRepository,
        private readonly GameSessionRepositoryInterface $gameSessionRepository,
        private readonly HeroRepositoryInterface $heroRepository,
        private readonly UnitOfWorkInterface $unitOfWork,
        private readonly TurnGuard $turnGuard
    ) {
    }

    final public function execute(ActionCommand $command) : void
    {
        $this->logger->debug('Action received');

        if ($this->commandRepository->get($command->commandId) !== null)
            return;

        $gameSession = $this->gameSessionRepository->get($command->sessionId);

        if ($gameSession === null)
            return;

        $heroRecord = $this->heroRepository->findByGameSessionAndUser($command->sessionId, $command->userId);

        if ($heroRecord === null)
            return;

        $reason = $this->turnGuard->check($gameSession, $command->userId, $this->acceptedStates());

        if ($reason !== null)
        {
            $this->reject($command, $reason);
            return;
        }

        $this->logger->debug('Processing action');

        $turnBefore = $gameSession->getTurnNumber();

        $dungeonService = $this->dungeonServiceFactory->createFor($gameSession);

        $inventory = $this->inventorySerializer->deserialize($heroRecord->getInventoryState());
        $hero = $heroRecord->toHero($inventory);

        $outcome = $this->handle($command, $dungeonService, $gameSession, $hero);

        if ($outcome instanceof Rejection)
        {
            $this->reject($command, $outcome->reason);
            return;
        }

        $events = $this->buildEvents($command, $outcome, $gameSession, $hero);

        if ($gameSession->getTurnNumber() !== $turnBefore)
        {
            $events[] = new TurnChangedEvent(
                $command->sessionId,
                $command->commandId,
                $gameSession->getActiveUserId(),
                $gameSession->getTurnState(),
                $gameSession->getMovesRemaining(),
                $gameSession->getTurnNumber()
            );
        }

        $this->logger->debug('Stamping events');

        $this->stampEvents($events, $gameSession);

        $inventoryState = $this->inventorySerializer->serialize($hero->getInventory());
        $heroRecord->updateInventoryState($inventoryState);
        $heroRecord->updateFromHero($hero);

        $this->gameSessionRepository->persist($gameSession);
        $this->heroRepository->persist($heroRecord);
        $this->commandRepository->persist(new ProcessedCommand($command->commandId));

        $this->unitOfWork->commit();

        $this->dispatchEvents($events);
    }

    private function reject(ActionCommand $command, RejectionReason $reason): void
    {
        $this->bus->dispatch(new CommandRejectedEvent(
            $command->sessionId,
            $command->commandId,
            $command->userId,
            $command->name(),
            $reason
        ));
    }

    /** @param list<GameEvent> $events  */
    private function stampEvents(array $events, GameSession $gameSession)
    {
        foreach($events as $event)
        {
            $event->stamp($gameSession->nextVersion());
        }
    }

    /** @param list<GameEvent> $events  */
    private function dispatchEvents(array $events)
    {
        $this->logger->debug('Starting event dispatch...');
        foreach ($events as $event)
        {
            try {
                $this->logger->debug('Dispatching event: {type}', ['type' => $event->getEventType()]);
                $this->bus->dispatch($event);
            } catch (\Throwable $e) {
                $this->logger->critical(
                    'Event {type} sa po commite nepodarilo odoslať, klienti musia načítať /state.',
                    ['type' => $event->getEventType(), 'commandId' => $event->commandId, 'exception' => $e]
                );
            }
        }
    }

    protected function updateDungeon(GameSession $gameSession, DungeonService $dungeonService)
    {
        $updatedRecord = $dungeonService->createDungeonRecord();
        $dungeonState = $this->dungeonSerializer->serialize($updatedRecord);

        $gameSession->updateDungeonState($dungeonState);
    }

    /**@return TurnState[] */
    abstract protected function acceptedStates() : array;

    abstract protected function handle(ActionCommand $command, DungeonService $dungeonService, GameSession $gameSession, Hero $hero) : ActionResult|Rejection;

    /** @return list<GameEvent> */
    abstract protected function buildEvents(ActionCommand $command, ActionResult $result, GameSession $gameSession, Hero $hero) : array;
}
