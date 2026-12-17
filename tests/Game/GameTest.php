<?php

declare(strict_types=1);

namespace App\Tests\Game;

use App\Game\Domain\Combat\CombatResult;
use App\Game\Domain\Combat\Dice;
use App\Game\Domain\Combat\Event\DiceRolled;
use App\Game\Domain\Combat\LootOutcome;
use App\Game\Domain\DomainEvent;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Dungeon;
use App\Game\Domain\Dungeon\Event\TokenChanged;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Dungeon\Tokens\ItemToken;
use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use App\Game\Domain\Event\CombatResolved;
use App\Game\Domain\Event\PlayerMoved;
use App\Game\Domain\Exceptions\PlayerNotInGame;
use App\Game\Domain\Exceptions\RuleViolation;
use App\Game\Domain\Game;
use App\Game\Domain\GameId;
use App\Game\Domain\GameStatus;
use App\Game\Domain\Hero\Hero;
use App\Game\Domain\Inventory\Event\InventoryChanged;
use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\Inventory\InventorySlot;
use App\Game\Domain\Item\ItemType;
use App\Game\Domain\Item\Weapon;
use App\Game\Domain\PlayerId;
use App\Game\Domain\RejectionReason;
use App\Game\Domain\Turn\Event\TurnChanged;
use App\Game\Domain\Turn\Turn;
use App\Game\Domain\Turn\TurnState;
use App\Game\Domain\Version;
use App\Game\Infrastructure\Fake\FakeDice;
use App\Game\Infrastructure\Fake\FakeTileDeck;
use App\Game\Infrastructure\Fake\FakeTokenBag;
use App\Tests\Factory\DungeonFactory;
use PHPUnit\Framework\TestCase;

final class GameTest extends TestCase
{
    private const ALICE = 1;
    private const BOB = 2;

    public function testMoveOntoMonsterStartsCombat(): void
    {
        $game = $this->game(DungeonFactory::withTunnelWest(new MonsterToken(1)));

        $this->move($game, self::ALICE, Direction::West);
        $events = $game->pullEvents();

        self::assertSame([PlayerMoved::class], $this->types($events));

        $event = $events[0];

        self::assertInstanceOf(PlayerMoved::class, $event);
        self::assertSame(TurnState::AwaitingAttack, $event->turnState);
        self::assertSame(3, $event->movesRemaining);
        self::assertSame([1], $this->versions($events));
        self::assertEquals(new Position(0, 0), $game->turn()->retreatPosition());
        self::assertEquals(new Position(-1, 0), $game->heroes()[self::ALICE]->position());
    }

    public function testLastMoveEndsTheTurn(): void
    {
        $turn = Turn::restore($this->id(self::ALICE), 1, TurnState::Normal, null, null, 1);
        $game = $this->game(DungeonFactory::withTunnelWest(), $turn);

        $this->move($game, self::ALICE, Direction::West);
        $events = $game->pullEvents();

        self::assertSame([PlayerMoved::class, TurnChanged::class], $this->types($events));
        self::assertSame([1, 2], $this->versions($events));

        $event = $events[1];

        self::assertInstanceOf(TurnChanged::class, $event);
        self::assertSame(self::BOB, $event->active->value);
        self::assertSame(2, $event->turnNumber);
    }

    public function testRejectedCommandChangesNothing(): void
    {
        $game = $this->game(DungeonFactory::withTunnelWest());

        self::assertSame(RejectionReason::NotYourTurn, $this->violation(fn () => $this->move($game, self::BOB, Direction::West))->reason);
        self::assertSame(RejectionReason::MovementBlocked, $this->violation(fn () => $this->move($game, self::ALICE, Direction::East))->reason);
        self::assertSame(RejectionReason::NotAwaitingAttack, $this->violation(fn () => $this->attack($game, self::ALICE))->reason);

        self::assertSame(0, $game->version()->value);
        self::assertSame([], $game->pullEvents());
        self::assertEquals(new Position(0, 0), $game->heroes()[self::ALICE]->position());
        self::assertSame(4, $game->turn()->movesRemaining);
    }

    public function testVictoryWithDropAddsItemAndEndsTurn(): void
    {
        $game = $this->game(DungeonFactory::withTunnelWest(new MonsterToken(1, new Weapon(2))));
        $this->move($game, self::ALICE, Direction::West);
        $game->pullEvents();

        $this->attack($game, self::ALICE);
        $events = $game->pullEvents();

        self::assertSame([DiceRolled::class, CombatResolved::class, TokenChanged::class, InventoryChanged::class, TurnChanged::class], $this->types($events));
        self::assertSame([2, 3, 4, 5, 6], $this->versions($events));

        $event = $events[1];

        self::assertInstanceOf(CombatResolved::class, $event);
        self::assertSame(LootOutcome::Added, $event->lootOutcome);
        self::assertSame(TurnState::Normal, $event->turnState);
        self::assertNull($event->newPosition);
        self::assertSame(self::BOB, $game->turn()->active->value);
        self::assertCount(1, $game->heroes()[self::ALICE]->inventory()->items(ItemType::Weapons));
        self::assertNull($game->dungeonSnapshot()->tokens()[(new Position(-1, 0))->__toString()] ?? null);
    }

    public function testFullInventoryWaitsForLootChoiceAndSwapLeavesOldItemsOnTheGround(): void
    {
        $full = Inventory::of(new Weapon(1), new Weapon(2));
        $game = $this->game(DungeonFactory::withTunnelWest(new MonsterToken(1, new Weapon(3))), inventory: $full);
        $alice = $this->id(self::ALICE);

        $this->move($game, self::ALICE, Direction::West);
        $this->attack($game, self::ALICE);
        $events = $game->pullEvents();

        self::assertSame([PlayerMoved::class, DiceRolled::class, CombatResolved::class, TokenChanged::class], $this->types($events));

        $event = $events[2];

        self::assertInstanceOf(CombatResolved::class, $event);
        self::assertSame(LootOutcome::ChoiceRequired, $event->lootOutcome);
        self::assertSame(TurnState::AwaitingLootChoice, $game->turn()->state());
        self::assertSame(self::ALICE, $game->turn()->active->value);

        $version = $game->version()->value;
        self::assertSame(RejectionReason::InventoryFull, $this->violation(fn () => $game->resolveLoot($alice, true))->reason);
        self::assertSame(RejectionReason::InvalidDiscard, $this->violation(fn () => $game->resolveLoot($alice, true, new InventorySlot(ItemType::Scrolls, 0)))->reason);
        self::assertSame($version, $game->version()->value);
        self::assertSame($full, $game->heroes()[self::ALICE]->inventory());

        $game->resolveLoot($alice, true, new InventorySlot(ItemType::Weapons, 0));
        $events = $game->pullEvents();

        self::assertSame([InventoryChanged::class, TokenChanged::class, TurnChanged::class], $this->types($events));

        $event = $events[1];

        self::assertInstanceOf(TokenChanged::class, $event);

        $token = $event->token;

        self::assertInstanceOf(ItemToken::class, $token);

        $item = $token->item();

        self::assertInstanceOf(Weapon::class, $item);
        self::assertSame(1, $item->bonus());
        self::assertSame([2, 3], array_map(fn (Weapon $w) => $w->bonus(), $game->heroes()[self::ALICE]->inventory()->items(ItemType::Weapons)));
        self::assertSame(self::BOB, $game->turn()->active->value);
    }

    public function testDefeatCostsHealthAndReturnsTheHero(): void
    {
        $dice = new FakeDice();
        $dice->setThrow(1);

        $game = $this->game(DungeonFactory::withTunnelWest(new MonsterToken(20), $dice));
        $this->move($game, self::ALICE, Direction::West);
        $game->pullEvents();

        $this->attack($game, self::ALICE);
        $events = $game->pullEvents();
        $event = $events[1];

        self::assertInstanceOf(CombatResolved::class, $event);
        self::assertSame(4, $event->heroHealth->value);
        self::assertEquals(new Position(0, 0), $event->newPosition);
        self::assertEquals(new Position(0, 0), $game->heroes()[self::ALICE]->position());
        self::assertSame(TurnChanged::class, $events[2]::class);
        self::assertNotNull($game->dungeonSnapshot()->tokens()[(new Position(-1, 0))->__toString()]);
    }

    public function testDrawReturnsTheHeroWithoutDamage(): void
    {
        $game = $this->game(DungeonFactory::withTunnelWest(new MonsterToken(12)));
        $this->move($game, self::ALICE, Direction::West);
        $game->pullEvents();

        $this->attack($game, self::ALICE);
        $events = $game->pullEvents();

        $event = $events[1];
        self::assertInstanceOf(CombatResolved::class, $event);

        self::assertSame(CombatResult::DRAW, $event->result);
        self::assertSame(5, $event->heroHealth->value);
        self::assertEquals(new Position(0, 0), $event->newPosition);
        self::assertEquals(new Position(0, 0), $game->heroes()[self::ALICE]->position());
    }

    public function testUnknownPlayerIsNotInTheGame(): void
    {
        $this->expectException(PlayerNotInGame::class);

        $this->move($this->game(DungeonFactory::withTunnelWest()), 99, Direction::West);
    }

    private function id(int $value): PlayerId
    {
        return new PlayerId($value);
    }

    private function game(Dungeon $dungeon, ?Turn $turn = null, ?Inventory $inventory = null): Game
    {
        return Game::reconstitute(
            new GameId(7),
            GameStatus::Active,
            Version::initial(),
            $turn ?? Turn::start($this->id(self::ALICE)),
            [
                self::ALICE => new Hero(new Position(0, 0), 5, $inventory),
                self::BOB => new Hero(new Position(0, 0), 5)
            ],
            $dungeon
        );
    }

    private function move(Game $game, int $player, Direction $direction): void
    {
        $game->move($this->id($player), $direction, new FakeTileDeck(), new FakeTokenBag());
    }

    private function attack(Game $game, int $player, ?Dice $dice = null): void
    {
        $game->attack($this->id($player), $dice ?? new FakeDice());
    }

    /** @return list<class-string<DomainEvent>> */
    private function types(array $events): array
    {
        return array_map(fn (DomainEvent $e) => $e::class, $events);
    }

    /** @return list<int> */
    private function versions(array $events): array
    {
        return array_map(fn (DomainEvent $e) => $e->version->value, $events);
    }

    private function violation(callable $action): RuleViolation
    {
        try {
            $action();
        } catch (RuleViolation $violation) {
            return $violation;
        }

        self::fail('Mala vyhodiť RuleViolation');
    }
}
