<?php

declare(strict_types=1);

namespace App\Game\Application;

use App\Game\Application\Command\ActionCommand;
use App\Game\Application\Event\CommandRejectedEvent;
use App\Game\Application\Port\EventOutbox;
use App\Game\Domain\Exceptions\PlayerNotInGame;
use App\Game\Domain\Exceptions\RuleViolation;
use App\Game\Domain\Game;
use App\Game\Domain\GameRepository;
use Psr\Log\LoggerInterface;

final class GameCommandRunner
{
    public function __construct(
        private readonly GameRepository $games,
        private readonly EventOutbox $outbox,
        private readonly GameEventTranslator $translator,
        private readonly LoggerInterface $logger
    ) {}

    /** @param callable(Game): void $action */
    public function run(ActionCommand $command, callable $action): CommandOutcome
    {
        $game = $this->games->get($command->gameId());

        if ($game === null)
            return CommandOutcome::Ignored;

        try {
            $action($game);
        } catch (PlayerNotInGame) {
            return CommandOutcome::Ignored;
        } catch (RuleViolation $violation)
        {
            if ($violation->inconsistentState)
            {
                $this->logger->error('Hra {id}: nekonzistentný stav pri príkaze {command}.', [
                    'id' => $command->sessionId, 'command' => $command->name()
                ]);
            }

            $this->outbox->append(new CommandRejectedEvent(
                $command->sessionId, $command->commandId, $command->userId, $command->name(), $violation->reason
            ));

            return CommandOutcome::Rejected;
        }

        $this->games->save($game);

        foreach ($game->pullEvents() as $event)
        {
            $this->outbox->append($this->translator->translate($event, $command->commandId));
        }

        return CommandOutcome::Accepted;
    }
}
