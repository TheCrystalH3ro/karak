<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon;

use App\Game\Domain\Combat\CombatResolver;
use App\Game\Domain\Combat\CombatResult;
use App\Game\Domain\Combat\Dice;
use App\Game\Domain\Combat\Exceptions\InvalidTokenException;
use App\Game\Domain\Combat\Fight;
use App\Game\Domain\Dungeon\Exceptions\InvalidMovementException;
use App\Game\Domain\Dungeon\Exceptions\InvalidPlacementException;
use App\Game\Domain\Dungeon\Signal\MonsterCombatSignal;
use App\Game\Domain\Dungeon\Signal\TokenDrawRequestSignal;
use App\Game\Domain\Dungeon\Tokens\ItemToken;
use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use App\Game\Domain\Item\Item;

final class Dungeon
{
    /** @var array<string, Tile> */
    private array $tiles;

    /** @var array<string, Token> */
    private array $tokens;

    /**
     * @param array<string, Tile> $tiles
     * @param array<string, Token> $tokens
     */
    private function __construct(array $tiles, array $tokens)
    {
        $this->tiles = $tiles;
        $this->tokens = $tokens;
    }

    public static function startingWith(Tile $start): self
    {
        return new self([(new Position(0, 0))->__toString() => $start], []);
    }

    public static function reconstitute(DungeonSnapshot $snapshot): self
    {
        return new self($snapshot->tiles(), $snapshot->tokens());
    }

    public function snapshot(): DungeonSnapshot
    {
        return new DungeonSnapshot($this->tiles, $this->tokens);
    }

    /** @throws InvalidPlacementException */
    public function tileAt(Position $position): Tile
    {
        return $this->tiles[$position->__toString()] ?? throw new InvalidPlacementException(InvalidPlacementReason::NOT_FOUND);
    }

    public function hasTile(Position $position): bool
    {
        return isset($this->tiles[$position->__toString()]);
    }

    /** @throws InvalidPlacementException */
    public function placeTile(Position $from, Direction $direction, Tile $newTile, TokenBag $bag): void
    {
        $currentTile = $this->tileAt($from);
        $to = $from->neighbor($direction);

        $this->validateTilePlacement($currentTile, $newTile, $direction, $to);

        $key = $to->__toString();
        $this->tiles[$key] = $newTile;

        if ($newTile->onTilePlaced() instanceof TokenDrawRequestSignal)
            $this->tokens[$key] = $bag->draw();
    }

    public function tokenAt(Position $position): ?Token
    {
        return $this->tokens[$position->__toString()] ?? null;
    }

    public function tokenCount(): int
    {
        return count($this->tokens);
    }

    public function placeToken(Token $token, Position $position): void
    {
        $this->tokens[$position->__toString()] = $token;
    }

    public function removeTokenAt(Position $position): void
    {
        unset($this->tokens[$position->__toString()]);
    }

    public function groundItemAt(Position $position): ?Item
    {
        $token = $this->tokenAt($position);

        return $token instanceof ItemToken ? $token->item() : null;
    }

    public function dropItem(Position $position, Item $item): void
    {
        $this->placeToken(new ItemToken($item), $position);
    }

    /** @throws InvalidMovementException */
    public function step(Position $from, Direction $direction, TileDeck $deck, TokenBag $bag): Step
    {
        if (!$this->tileAt($from)->hasOpening($direction))
            throw new InvalidMovementException();

        $to = $from->neighbor($direction);
        $tilePlaced = null;

        if (!$this->hasTile($to))
        {
            $tile = $deck->draw($direction->opposite());

            try {
                $this->placeTile($from, $direction, $tile, $bag);
            } catch (InvalidPlacementException) {
                $deck->return($tile);
                throw new InvalidMovementException();
            }

            $tilePlaced = $tile;
        } elseif (!$this->tileAt($to)->hasOpening($direction->opposite())) {
            throw new InvalidMovementException();
        }

        $token = $this->tokenAt($to);

        if ($token === null)
            return new Step($from, $to, $tilePlaced);

        return new Step(
            $from,
            $to,
            $tilePlaced,
            $tilePlaced !== null ? $token : null,
            $token->onTokenCollision() instanceof MonsterCombatSignal
        );
    }

    /** @throws InvalidTokenException */
    public function fight(Position $at, Dice $dice): Fight
    {
        $token = $this->tokenAt($at);

        if (!$token instanceof MonsterToken)
            throw new InvalidTokenException();

        $roll = CombatResolver::resolve($token->strength(), $dice);
        $victory = $roll->result === CombatResult::VICTORY;

        if ($victory)
            $this->removeTokenAt($at);

        return new Fight($roll->result, $roll->rolls, $victory ? $token->drop() : null);
    }

    /** @throws InvalidPlacementException */
    private function validateTilePlacement(Tile $currentTile, Tile $newTile, Direction $direction, Position $targetPosition): void
    {
        if (!$currentTile->hasOpening($direction))
            throw new InvalidPlacementException(InvalidPlacementReason::NO_EXIT);

        if (!$newTile->hasOpening($direction->opposite()))
            throw new InvalidPlacementException(InvalidPlacementReason::NO_ENTRANCE);

        if ($this->hasTile($targetPosition))
            throw new InvalidPlacementException(InvalidPlacementReason::OCCUPIED);
    }
}
