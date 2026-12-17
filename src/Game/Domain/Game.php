<?php

declare(strict_types=1);

namespace App\Game\Domain;


use App\Game\Domain\Combat\CombatResult;
use App\Game\Domain\Combat\Dice;
use App\Game\Domain\Combat\Event\DiceRolled;
use App\Game\Domain\Combat\Exceptions\InvalidTokenException;
use App\Game\Domain\Combat\LootOutcome;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Dungeon;
use App\Game\Domain\Dungeon\DungeonSnapshot;
use App\Game\Domain\Dungeon\Exceptions\InvalidMovementException;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Dungeon\Event\TokenChanged;
use App\Game\Domain\Dungeon\TileDeck;
use App\Game\Domain\Dungeon\TokenBag;
use App\Game\Domain\Dungeon\Tokens\TreasureToken;
use App\Game\Domain\Event\CombatResolved;
use App\Game\Domain\Event\PlayerMoved;
use App\Game\Domain\Exceptions\PlayerNotInGame;
use App\Game\Domain\Exceptions\RuleViolation;
use App\Game\Domain\Hero\Hero;
use App\Game\Domain\Inventory\Event\InventoryChanged;
use App\Game\Domain\Inventory\Exceptions\InvalidDiscardException;
use App\Game\Domain\Inventory\Exceptions\InventoryFullException;
use App\Game\Domain\Inventory\Exceptions\MissingKeyException;
use App\Game\Domain\Inventory\InventorySlot;
use App\Game\Domain\Item\Item;
use App\Game\Domain\Item\Treasure;
use App\Game\Domain\Turn\Event\TurnChanged;
use App\Game\Domain\Turn\Turn;
use App\Game\Domain\Turn\TurnAction;
use App\Game\Domain\Turn\TurnRules;
use Closure;
use LogicException;

final class Game
{
    /** @var list<DomainEvent> */
    private array $events = [];

    /** @param array<int, Hero> $heroes */
    private function __construct(
        private readonly GameId $id,
        private readonly GameStatus $status,
        private Version $version,
        private Turn $turn,
        private readonly array $heroes,
        private readonly Dungeon $dungeon
    )
    {}

    /** @param array<int, Hero> $heroes */
    public static function reconstitute(GameId $id, GameStatus $status, Version $version, Turn $turn, array $heroes, Dungeon $dungeon) : self
    {
        return new self($id, $status, $version, $turn, $heroes, $dungeon);
    }

    public function id(): GameId
    {
        return $this->id;
    }

    public function status(): GameStatus
    {
        return $this->status;
    }

    public function version(): Version
    {
        return $this->version;
    }

    public function turn(): Turn
    {
        return $this->turn;
    }

    /** @return array<int, Hero> */
    public function heroes(): array
    {
        return $this->heroes;
    }

    public function dungeonSnapshot(): DungeonSnapshot
    {
        return $this->dungeon->snapshot();
    }

    /** @return list<DomainEvent> */
    public function pullEvents(): array
    {
        $events = $this->events;
        $this->events = [];

        return $events;
    }

    public function move(PlayerId $by, Direction $direction, TileDeck $deck, TokenBag $bag) : void
    {
        $hero = $this->actor($by, TurnAction::Move);

        try {
            $step = $this->dungeon->step($hero->position(), $direction, $deck, $bag);
        } catch (InvalidMovementException) {
            throw RuleViolation::because(RejectionReason::MovementBlocked);
        }

        $hero->moveTo($step->to);

        $turn = $step->startedCombat ? $this->turn->enterCombat($step->from) : $this->turn;
        $turn = $turn->consumeMove();
        $turnEnded = $turn->isExhausted();

        $this->turn = $turnEnded ? $turn->end($this->turnOrder()) : $turn;

        $this->record(fn (GameId $game, Version $version) => new PlayerMoved(
            $game, $version, $by, $step->from, $step->to, $this->turn->state(), $this->turn->movesRemaining, $step->tilePlaced, $step->tokenPlaced
        ));

        if ($turnEnded)
            $this->recordTurnChanged();
    }

    public function attack(PlayerId $by, Dice $dice): void
    {
        $hero = $this->actor($by, TurnAction::Attack);
        $retreat = $this->turn->retreatPosition() ?? throw new LogicException('Pozícia ústupu chýba.');

        try {
            $fight = $this->dungeon->fight($hero->position(), $dice);
        } catch (InvalidTokenException) {
            throw RuleViolation::because(RejectionReason::NotAwaitingAttack, inconsistentState: true);
        }

        $newPosition = $fight->result === CombatResult::VICTORY ? null : $retreat;

        if ($fight->result === CombatResult::DEFEAT)
            $hero->loseHealth();

        if ($newPosition !== null)
            $hero->moveTo($newPosition);

        $loot = $fight->drop;
        $outcome = LootOutcome::None;

        if ($loot !== null)
        {
            $outcome = $hero->canCarry($loot) ? LootOutcome::Added : LootOutcome::ChoiceRequired;

            if ($outcome === LootOutcome::Added)
                $hero->carry($loot);
        }

        $turnEnded = $outcome !== LootOutcome::ChoiceRequired;

        $this->turn = $turnEnded ? $this->turn->end($this->turnOrder()) : $this->turn->awaitLootChoice($loot);

        $this->record(fn (GameId $game, Version $version) => new DiceRolled($game, $version, $by, $fight->rolls));
        $this->record(fn (GameId $game, Version $version) => new CombatResolved(
            $game, $version, $by, $fight->result, $hero->health(), $this->turn->state(), $newPosition, $loot, $outcome
        ));

        if ($fight->result === CombatResult::VICTORY)
            $this->record(fn (GameId $game, Version $version) => new TokenChanged($game, $version, $hero->position(), null));

        if ($outcome === LootOutcome::Added)
            $this->recordInventoryChanged($by, $hero);

        if ($turnEnded)
            $this->recordTurnChanged();
    }

    public function resolveLoot(PlayerId $by, bool $keepNew, ?InventorySlot $discard = null)
    {
        $hero = $this->actor($by, TurnAction::ResolveLoot);
        $pending = $this->turn->pendingItem() ?? throw new LogicException('Čakajúci predmet chýba.');
        $position = $hero->position();

        $left = $keepNew ? $this->acquire($hero, $pending, $discard) : $pending;

        $this->leaveOnGround($position, $left);
        $this->turn = $this->turn->end($this->turnOrder());

        $this->recordInventoryChanged($by, $hero);
        $this->record(fn (GameId $game, Version $version) => new TokenChanged($game, $version, $position, $this->dungeon->tokenAt($position)));
        $this->recordTurnChanged();
    }

    public function pickUp(PlayerId $by, ?InventorySlot $discard = null): void
    {
        $hero = $this->actor($by, TurnAction::PickUp);
        $position = $hero->position();
        $ground = $this->dungeon->groundItemAt($position) ?? throw RuleViolation::because(RejectionReason::NothingToPickUp);

        $left = $this->acquire($hero, $ground, $discard);

        $this->leaveOnGround($position, $left);
        $this->turn = $this->turn->end($this->turnOrder());

        $this->recordInventoryChanged($by, $hero);
        $this->record(fn (GameId $game, Version $version) => new TokenChanged($game, $version, $position, $this->dungeon->tokenAt($position)));
        $this->recordTurnChanged();
    }

    public function openChest(PlayerId $by): void
    {
        $hero = $this->actor($by, TurnAction::OpenChest);
        $position = $hero->position();
        $token = $this->dungeon->tokenAt($position);

        if (!$token instanceof TreasureToken)
            throw RuleViolation::because(RejectionReason::NoChest);

        try {
            $hero->openChest(new Treasure($token->value()));
        } catch (MissingKeyException) {
            throw RuleViolation::because(RejectionReason::NoKey);
        }

        $this->dungeon->removeTokenAt($position);
        $this->turn = $this->turn->end($this->turnOrder());

        $this->recordInventoryChanged($by, $hero);
        $this->record(fn (GameId $game, Version $version) => new TokenChanged($game, $version, $position, null));
        $this->recordTurnChanged();
    }

    private function actor(PlayerId $by, TurnAction $action): Hero
    {
        $hero = $this->heroes[$by->value] ?? throw new PlayerNotInGame($by);

        $reason = TurnRules::check($this->status, $this->turn->active, $this->turn->state(), $by, $action);

        if ($reason !== null)
            throw RuleViolation::because($reason);

        return $hero;
    }

    private function acquire(Hero $hero, Item $item, ?InventorySlot $discard): ?Item
    {
        try {
            return $hero->acquire($item, $discard);
        } catch (InventoryFullException) {
            throw RuleViolation::because(RejectionReason::InventoryFull);
        } catch (InvalidDiscardException) {
            throw RuleViolation::because(RejectionReason::InvalidDiscard);
        }
    }

    private function leaveOnGround(Position $position, ?Item $left) : void
    {
        if ($left === null)
            $this->dungeon->removeTokenAt($position);
        else
            $this->dungeon->dropItem($position, $left);
    }

    /** @return list<PlayerId> */
    private function turnOrder(): array
    {
        $ids = array_keys($this->heroes);
        sort($ids);

        return array_map(fn (int $id) => new PlayerId($id), $ids);
    }

    private function recordInventoryChanged(PlayerId $by, Hero $hero): void
    {
        $inventory = $hero->inventory();

        $this->record(fn (GameId $game, Version $version) => new InventoryChanged($game, $version, $by, $inventory));
    }

    private function recordTurnChanged(): void
    {
        $this->record(fn (GameId $game, Version $version) => new TurnChanged(
            $game, $version, $this->turn->active, $this->turn->state(), $this->turn->movesRemaining, $this->turn->number
        ));
    }

    /** @param Closure(int, int): DomainEvent $make */
    private function record(Closure $make): void
    {
        $this->version = $this->version->next();
        $this->events[] = $make($this->id, $this->version);
    }
}
