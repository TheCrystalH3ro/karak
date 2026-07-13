<?php

declare(strict_types=1);

namespace App\Service;

use App\Common\Position;
use App\Entity\Hero;
use App\Entity\Tokens\MonsterToken;
use App\Enums\CombatResult;
use App\Enums\Direction;
use App\Exceptions\InvalidMovementException;
use App\Exceptions\InvalidPlacementException;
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

    public function movePlayer(Hero $player, Direction $direction)
    {
        $currentPosition = $player->getPosition();

        $currentTile = $this->dungeonManager->getTile($currentPosition);

        if (!$currentTile->hasOpening($direction))
            throw new InvalidMovementException();

        $targetPosition = $currentPosition->neighbor($direction);

        $newTile = null;

        if (!$this->dungeonManager->containsTile($targetPosition))
        {
            try {
                $newTile = $this->tileBag->draw($direction->opposite());
                $this->dungeonManager->placeTile($currentPosition, $direction, $newTile);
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
            return;

        $signal = $token->onTokenCollision();

        if ($signal == null)
            return;

        if ($signal instanceof MonsterCombatSignal)
        {
            $this->monsterEncounter($player, $signal->getMonster(), $targetPosition, $currentPosition);
        }
    }

    public function monsterEncounter(Hero $player, MonsterToken $monster, Position $encounterPosition, Position $retreatPosition)
    {
        $result = $this->combatResolver->resolveCombat($monster);

        switch ($result)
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
    }

    public function createDungeonRecord() : DungeonRecord
    {
        return new DungeonRecord($this->dungeonManager->getTiles(), $this->dungeonManager->getTokens());
    }
}
