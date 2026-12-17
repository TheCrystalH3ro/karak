<?php

declare(strict_types=1);

namespace App\Tests\Game\Application;

use App\Game\Application\Command\AttackCommand;
use App\Game\Application\Command\MoveCommand;
use App\Game\Application\CommandOutcome;
use App\Game\Application\Event\CommandRejectedEvent;
use App\Game\Application\Event\PlayerMovedEvent;
use App\Game\Application\GameCommandRunner;
use App\Game\Application\GameEventTranslator;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Dungeon;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Game;
use App\Game\Domain\GameId;
use App\Game\Domain\GameStatus;
use App\Game\Domain\Hero\Hero;
use App\Game\Domain\PlayerId;
use App\Game\Domain\RejectionReason;
use App\Game\Domain\Turn\Turn;
use App\Game\Domain\Turn\TurnState;
use App\Game\Domain\Version;
use App\Game\Infrastructure\Fake\FakeDice;
use App\Game\Infrastructure\Fake\FakeLogger;
use App\Game\Infrastructure\Fake\FakeTileDeck;
use App\Game\Infrastructure\Fake\FakeTokenBag;
use App\Game\Infrastructure\Fake\InMemoryGameRepository;
use App\Game\Infrastructure\Outbox\InMemoryEventOutbox;
use App\Tests\Factory\DungeonFactory;
use Override;
use PHPUnit\Framework\TestCase;

final class GameCommandRunnerTest extends TestCase
{
    private InMemoryGameRepository $games;
    private InMemoryEventOutbox $outbox;
    private FakeLogger $logger;
    private GameCommandRunner $runner;

    #[Override]
    protected function setUp(): void
    {
        $this->games = new InMemoryGameRepository();
        $this->outbox = new InMemoryEventOutbox();
        $this->logger = new FakeLogger();
        $this->runner = new GameCommandRunner($this->games, $this->outbox, new GameEventTranslator(), $this->logger);

        $this->games->add($this->game(Turn::start(new PlayerId(1)), DungeonFactory::withTunnelWest()));
    }

    public function testAcceptedCommandSavesTheGameQueueAndQueuesTheTranslatedEvents(): void
    {
        $outcome = $this->move(new MoveCommand('cmd-1', 7, 1, Direction::West));

        self::assertSame(CommandOutcome::Accepted, $outcome);
        self::assertSame(1, $this->games->saveCount);
        self::assertCount(1, $this->outbox->events);
        self::assertInstanceOf(PlayerMovedEvent::class, $this->outbox->events[0]);
        self::assertSame('cmd-1', $this->outbox->events[0]->commandId);
        self::assertSame(1, $this->outbox->events[0]->toPayload()['version']);
    }

    public function testARuleViolationQueuesARejectionAndSavesNothing(): void
    {
        $outcome = $this->move(new MoveCommand('cmd-1', 7, 2, Direction::West));

        self::assertSame(CommandOutcome::Rejected, $outcome);
        self::assertSame(0, $this->games->saveCount);
        self::assertCount(1, $this->outbox->events);

        $event = $this->outbox->events[0];

        self::assertInstanceOf(CommandRejectedEvent::class, $event);
        self::assertSame(RejectionReason::NotYourTurn, $event->reason);
        self::assertSame('move', $event->command);
        self::assertSame(2, $event->userId);
    }

    public function testAnUnknownGameIsIgnored(): void
    {
        self::assertSame(CommandOutcome::Ignored, $this->move(new MoveCommand('cmd-1', 99, 1, Direction::West)));
        self::assertSame([], $this->outbox->events);
    }

    public function testAPlayerOutsideTheGameIsIgnored(): void
    {
        self::assertSame(CommandOutcome::Ignored, $this->move(new MoveCommand('cmd-1', 7, 99, Direction::West)));
        self::assertSame([], $this->outbox->events);
    }

    public function testAnInconsistentStateIsLoggedAndRejected(): void
    {
        $turn = Turn::restore(new PlayerId(1), 3, TurnState::AwaitingAttack, new Position(0, 0), null, 1);
        $this->games->add($this->game($turn, DungeonFactory::dungeon()));

        $command = new AttackCommand('cmd-1', 7, 1);
        $outcome = $this->runner->run($command, fn (Game $game) => $game->attack($command->playerId(), new FakeDice()));

        self::assertSame(CommandOutcome::Rejected, $outcome);
        self::assertCount(1, $this->logger->getRecords());
    }

    private function game(Turn $turn, Dungeon $dungeon): Game
    {
        return Game::reconstitute(
            new GameId(7), GameStatus::Active, Version::initial(), $turn, [1 => new Hero(new Position(0, 0), 5), 2 => new Hero(new Position(0, 0), 5)], $dungeon
        );
    }

    private function move(MoveCommand $command): CommandOutcome
    {
        return $this->runner->run($command, fn (Game $game) => $game->move($command->playerId(), $command->direction, new FakeTileDeck(), new FakeTokenBag()));
    }
}
