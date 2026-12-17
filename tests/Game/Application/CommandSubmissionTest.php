<?php

declare(strict_types=1);

namespace App\Tests\Game\Application;

use App\Game\Application\Command\ActionCommand;
use App\Game\Application\Command\AttackCommand;
use App\Game\Application\Command\MoveCommand;
use App\Game\Application\Command\ResolveLootCommand;
use App\Game\Application\CommandSubmission;
use App\Game\Application\Exceptions\CommandNotAllowed;
use App\Game\Application\Exceptions\NotInGame;
use App\Game\Application\TurnView;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\GameId;
use App\Game\Domain\GameStatus;
use App\Game\Domain\PlayerId;
use App\Game\Domain\RejectionReason;
use App\Game\Domain\Turn\TurnState;
use App\Game\Infrastructure\Fake\InMemoryGameAccess;
use App\Game\Infrastructure\Fake\InMemoryProcessedCommands;
use App\Game\Infrastructure\Fake\RecordingCommandBus;
use Override;
use PHPUnit\Framework\TestCase;

final class CommandSubmissionTest extends TestCase
{
    private InMemoryGameAccess $access;
    private InMemoryProcessedCommands $processed;
    private RecordingCommandBus $bus;
    private CommandSubmission $submission;

    #[Override]
    protected function setUp(): void
    {
        $this->access = new InMemoryGameAccess();
        $this->processed = new InMemoryProcessedCommands();
        $this->bus = new RecordingCommandBus();
        $this->submission = new CommandSubmission($this->access, $this->processed, $this->bus);

        foreach ([1, 2] as $player)
        {
            $this->access->add(new GameId(7), new PlayerId($player), $this->turn());
        }
    }

    public function testAnAllowedCommandIsDispatched(): void
    {
        $command = new MoveCommand('cmd-1', 7, 1, Direction::West);

        $this->submission->submit($command);

        self::assertSame([$command], $this->bus->dispatched);
    }

    public function testAPlayerOutsideTheGameIsRejectedAsNotInGame(): void
    {
        $this->expectException(NotInGame::class);

        $this->submission->submit(new MoveCommand('cmd-1', 7, 99, Direction::West));
    }

    public function testAnUnknownGameIsRejectedAsNotInGame(): void
    {
        $this->expectException(NotInGame::class);

        $this->submission->submit(new MoveCommand('cmd-1', 999, 1, Direction::West));
    }

    public function testNothingIsDispatchedWhenTheNotInGameCheckFails(): void
    {
        try {
            $this->submission->submit(new MoveCommand('cmd-1', 7, 99, Direction::West));
        } catch (NotInGame) {}

        self::assertSame([], $this->bus->dispatched);
    }

    public function testAnotherPlayersTurnIsRejected(): void
    {
        self::assertSame(RejectionReason::NotYourTurn, $this->reasonOf(new MoveCommand('cmd-1', 7, 2, Direction::West)));
        self::assertSame([], $this->bus->dispatched);
    }

    public function testTheWrongPhaseIsRejectedWithTheMatchingReason(): void
    {
        $this->access->add(new GameId(7), new PlayerId(1), $this->turn(TurnState::AwaitingAttack));

        self::assertSame(RejectionReason::AwaitingAttack, $this->reasonOf(new MoveCommand('cmd-1', 7, 1, Direction::West)));
        self::assertSame(RejectionReason::AwaitingAttack, $this->reasonOf(new ResolveLootCommand('cmd-2', 7, 1, true, null)));
    }

    public function testAnActionThatNeedsAnotherPhaseSaysWhatItExpected(): void
    {
        self::assertSame(RejectionReason::NotAwaitingAttack, $this->reasonOf(new AttackCommand('cmd-1', 7, 1)));
        self::assertSame(RejectionReason::NotAwaitingLootChoice, $this->reasonOf(new ResolveLootCommand('cmd-2', 7, 1, true, null)));
    }

    public function testAFinishedGameIsRejected(): void
    {
        $this->access->add(new GameId(7), new PlayerId(1), $this->turn(status: GameStatus::Finished));

        self::assertSame(RejectionReason::GameFinished, $this->reasonOf(new AttackCommand('cmd-1', 7, 1)));
    }

    public function testAlreadyProcessedCommandIsNotDispatchedAgainAndIsNotRejected(): void
    {
        $this->processed->add('cmd-1');
        $this->access->add(new GameId(7), new PlayerId(1), $this->turn(TurnState::AwaitingAttack));

        $this->submission->submit(new MoveCommand('cmd-1', 7, 1, Direction::West));

        self::assertSame([], $this->bus->dispatched);
    }

    public function testMembershipIsCheckedBeforeTheReplay(): void
    {
        $this->processed->add('cmd-1');

        $this->expectException(NotInGame::class);

        $this->submission->submit(new MoveCommand('cmd-1', 7, 99, Direction::West));
    }

    private function turn(TurnState $state = TurnState::Normal, GameStatus $status = GameStatus::Active): TurnView
    {
        return new TurnView($status, new PlayerId(1), $state);
    }

    private function reasonOf(ActionCommand $command): RejectionReason
    {
        try {
            $this->submission->submit($command);
        } catch (CommandNotAllowed $e) {
            return $e->reason;
        }

        self::fail('Mala vyhodiť CommandNotAllowed');
    }
}
