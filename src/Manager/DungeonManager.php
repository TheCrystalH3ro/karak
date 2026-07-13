<?php

declare(strict_types=1);

namespace App\Manager;

use App\Entity\DungeonTile;
use App\Common\Position;
use App\Entity\Token;
use App\Enums\Direction;
use App\Exceptions\InvalidPlacementException;
use App\Exceptions\Reason\InvalidPlacementReason;
use App\Game\TokenBag;
use App\Signals\TokenDrawRequestSignal;

class DungeonManager
{
    /**
     * @param array<string, DungeonTile> $tiles
     * @param array<string, Token> $tokens
     */
    public function __construct(
        private array $tiles,
        private array $tokens,
        private readonly TokenBag $tokenBag
    )
    {}

    /**
     * @return array<string, DungeonTile>
     */
    public function getTiles() : array
    {
        return $this->tiles;
    }

    /**
     * @return array<string, Token>
     */
    public function getTokens() : array
    {
        return $this->tokens;
    }

    public function getTile(Position $position) : DungeonTile
    {
        if (!$this->containsTile($position))
            throw new InvalidPlacementException(InvalidPlacementReason::NOT_FOUND);

        $key = $position->__toString();

        return $this->tiles[$key];
    }

    public function containsTile(Position $position) : bool
    {
        $key = $position->__toString();

        return isset($this->tiles[$key]);
    }

    public function getTokenCount() : int
    {
        return count($this->tokens);
    }

    public function placeTokenAt(Token $token, Position $position) : void
    {
        $key = $position->__toString();

        $this->tokens[$key] = $token;
    }

    public function getTokenAt(Position $position) : ?Token
    {
        $key = $position->__toString();

        if (!isset($this->tokens[$key]))
            return null;

        return $this->tokens[$key];
    }

    public function destroyTokenAt(Position $position) : void
    {
        $key = $position->__toString();

        if (!isset($this->tokens[$key]))
            return;

        unset($this->tokens[$key]);
    }

    public function placeStartTile(DungeonTile $tile) : void
    {
        $position = new Position(0, 0);

        $key = $position->__toString();

        $this->tiles[$key] = $tile;
    }

    public function placeTile(Position $from, Direction $direction, DungeonTile $newTile) : void
    {
        $currentTile = $this->getTile($from);

        if(!$currentTile->hasOpening($direction))
            throw new InvalidPlacementException(InvalidPlacementReason::NO_EXIT);

        if(!$newTile->hasOpening($direction->opposite()))
            throw new InvalidPlacementException(InvalidPlacementReason::NO_ENTRANCE);

        $to = $from->neighbor($direction);

        if($this->containsTile($to))
            throw new InvalidPlacementException(InvalidPlacementReason::OCCUPIED);

        $key = $to->__toString();

        $this->tiles[$key] = $newTile;

        $signal = $newTile->onTilePlaced();

        if ($signal instanceof TokenDrawRequestSignal)
        {
            $token = $this->tokenBag->draw();
            $this->tokens[$key] = $token;
        }
    }
}
