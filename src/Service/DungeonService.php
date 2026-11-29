<?php

declare(strict_types=1);

namespace App\Service;

use App\Common\Position;
use App\Entity\Hero;
use App\Entity\Item;
use App\Entity\Token;
use App\Entity\Tokens\ItemToken;
use App\Entity\Tokens\MonsterToken;
use App\Enums\CombatResult;
use App\Enums\Direction;
use App\Exceptions\InvalidMovementException;
use App\Exceptions\InvalidPlacementException;
use App\Exceptions\InvalidTokenException;
use App\Game\ActionResults\AttackResult;
use App\Game\ActionResults\MoveResult;
use App\Game\CombatRollResult;
use App\Game\TileBag;
use App\Manager\DungeonManager;
use App\Records\DungeonRecord;
use App\Signals\MonsterCombatSignal;

class DungeonService
{
    public function __construct(
        private readonly DungeonManager $dungeonManager,
        private readonly CombatResolver $combatResolver,
        private readonly TileBag $tileBag
    )
    {}

    public function movePlayer(Hero $player, Direction $direction) : MoveResult
    {
        $currentPosition = $player->getPosition();

        $currentTile = $this->dungeonManager->getTile($currentPosition);

        if (!$currentTile->hasOpening($direction))
            throw new InvalidMovementException();

        $targetPosition = $currentPosition->neighbor($direction);

        $newTile = null;

        $moveResult = new MoveResult($currentPosition, $targetPosition);

        if (!$this->dungeonManager->containsTile($targetPosition))
        {
            try {
                $newTile = $this->tileBag->draw($direction->opposite());
                $this->dungeonManager->placeTile($currentPosition, $direction, $newTile);

                $moveResult->tilePlaced = $newTile;
            } catch (InvalidPlacementException $e) {
                $this->tileBag->return($newTile);
                throw new InvalidMovementException();
            }
        } else {
            $newTile = $this->dungeonManager->getTile($targetPosition);
        }

        if (!$newTile->hasOpening($direction->opposite()))
            throw new InvalidMovementException();

        $player->setPosition($targetPosition);

        $token = $this->dungeonManager->getTokenAt($targetPosition);

        if ($token == null)
            return $moveResult;

        if ($moveResult->tilePlaced !== null)
            $moveResult->tokenPlaced = $token;

        $signal = $token->onTokenCollision();

        if ($signal == null)
            return $moveResult;

        if ($signal instanceof MonsterCombatSignal)
        {
            $moveResult->startedCombat = true;
        }

        return $moveResult;
    }

    public function playerAttack(Hero $player, Position $retreatPosition) : AttackResult
    {
        $token = $this->dungeonManager->getTokenAt($player->getPosition());

        if ($token === null || !$token instanceof MonsterToken)
            throw new InvalidTokenException();

        $rollResult = $this->monsterEncounter($player, $token, $player->getPosition(), $retreatPosition);

        $attackResult = new AttackResult($rollResult->result, $rollResult->rolls);

        if ($rollResult->result !== CombatResult::VICTORY)
            $attackResult->newPosition = $player->getPosition();

        if ($rollResult->result === CombatResult::VICTORY)
            $attackResult->drop = $token->getDrop();

        return $attackResult;
    }

    public function monsterEncounter(Hero $player, MonsterToken $monster, Position $encounterPosition, Position $retreatPosition) : CombatRollResult
    {
        $rollResult = $this->combatResolver->resolveCombat($monster);

        switch ($rollResult->result)
        {
            case CombatResult::VICTORY:
                $this->dungeonManager->destroyTokenAt($encounterPosition);
                break;
            case CombatResult::DEFEAT:
                $player->decreaseHealth();
                $player->setPosition($retreatPosition);
                break;
            case CombatResult::DRAW:
            default:
                $player->setPosition($retreatPosition);
                break;
        }

        return $rollResult;
    }

    public function createDungeonRecord() : DungeonRecord
    {
        return new DungeonRecord($this->dungeonManager->getTiles(), $this->dungeonManager->getTokens());
    }

    public function tokenAt(Position $position): ?Token
    {
        return $this->dungeonManager->getTokenAt($position);
    }

    public function groundItemAt(Position $position): ?Item
    {
        $token = $this->tokenAt($position);
        return $token instanceof ItemToken ? $token->getItem() : null;
    }

    public function dropItem(Position $position, Item $item): void
    {
        $this->dungeonManager->placeTokenAt(new ItemToken($item), $position);
    }

    public function clearToken(Position $position): void
    {
        $this->dungeonManager->destroyTokenAt($position);
    }
}
