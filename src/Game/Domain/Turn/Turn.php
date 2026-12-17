<?php

declare(strict_types=1);

namespace App\Game\Domain\Turn;

use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Item\Item;
use App\Game\Domain\PlayerId;
use App\Game\Domain\Turn\Phases\AwaitingAttackPhase;
use App\Game\Domain\Turn\Phases\AwaitingLootChoicePhase;
use App\Game\Domain\Turn\Phases\NormalPhase;
use InvalidArgumentException;

final readonly class Turn
{
    public const MAX_MOVES = 4;

    private function __construct(
        public PlayerId $active,
        public int $movesRemaining,
        public TurnPhase $phase,
        public int $number
    ) {
    }

    public static function start(PlayerId $first): self
    {
        return new self($first, self::MAX_MOVES, new NormalPhase(), 1);
    }

    public static function restore(PlayerId $active, int $moves, TurnState $state, ?Position $retreat, ?Item $pending, int $number)
    {
        $phase = match ($state) {
            TurnState::Normal => new NormalPhase(),
            TurnState::AwaitingAttack => new AwaitingAttackPhase($retreat ?? throw new InvalidArgumentException('Chýba pozícia ústupu.')),
            TurnState::AwaitingLootChoice => new AwaitingLootChoicePhase($pending ?? throw new InvalidArgumentException('Chýba čakajúci predmet.'))
        };

        return new self($active, $moves, $phase, $number);
    }

    public function enterCombat(Position $retreatTo): self
    {
        return new self($this->active, $this->movesRemaining, new AwaitingAttackPhase($retreatTo), $this->number);
    }

    public function awaitLootChoice(Item $item): self
    {
        return new self($this->active, $this->movesRemaining, new AwaitingLootChoicePhase($item), $this->number);
    }

    public function consumeMove(): self
    {
        return new self($this->active, $this->movesRemaining - 1, $this->phase, $this->number);
    }

    public function state(): TurnState
    {
        return $this->phase->state();
    }

    public function retreatPosition(): ?Position
    {
        return $this->phase instanceof AwaitingAttackPhase ? $this->phase->retreatTo : null;
    }

    public function pendingItem(): ?Item
    {
        return $this->phase instanceof AwaitingLootChoicePhase ? $this->phase->pending : null;
    }

    public function isExhausted(): bool
    {
        return $this->movesRemaining <= 0 && $this->phase instanceof NormalPhase;
    }

    /** @param list<PlayerId> $order */
    public function end(array $order): self
    {
        foreach($order as $i => $id)
            if ($id->equals($this->active))
                return new self($order[($i + 1) % count($order)], self::MAX_MOVES, new NormalPhase(), $this->number + 1);

        return new self($order[0], self::MAX_MOVES, new NormalPhase(), $this->number + 1);
    }
}
