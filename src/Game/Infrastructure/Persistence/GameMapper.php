<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Persistence;

use App\Game\Domain\Dungeon\Dungeon;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Game;
use App\Game\Domain\GameId;
use App\Game\Domain\GameStatus;
use App\Game\Domain\Hero\Hero;
use App\Game\Domain\NewGame;
use App\Game\Domain\PlayerId;
use App\Game\Domain\Turn\Turn;
use App\Game\Domain\Turn\TurnState;
use App\Game\Domain\Version;
use App\Game\Infrastructure\Serializer\DungeonSerializer;
use App\Game\Infrastructure\Serializer\InventorySerializer;
use App\Game\Infrastructure\Serializer\ItemSerializer;
use Psr\Log\LoggerInterface;

final class GameMapper
{
    public function __construct(
        private readonly DungeonSerializer $dungeons,
        private readonly InventorySerializer $inventories,
        private readonly ItemSerializer $items,
        private readonly LoggerInterface $logger
    ) {}

    public function toGame(GameRecord $record): Game
    {
        $heroes = [];

        foreach ($record->players() as $player)
        {
            $heroes[$player->userId()] = $this->hero($player);
        }

        return Game::reconstitute(
            new GameId($record->id()),
            $record->gameStatus(),
            Version::of($record->stateVersion()),
            $this->turn($record),
            $heroes,
            Dungeon::reconstitute($this->dungeons->deserialize($record->dungeonState()))
        );
    }

    public function hero(PlayerRecord $player): Hero
    {
        return new Hero(
            new Position($player->positionX(), $player->positionY()),
            $player->health(),
            $this->inventories->deserialize($player->inventoryState())
        );
    }

    public function apply(Game $game, GameRecord $record): void
    {
        $turn = $game->turn();

        $record->updateState(
            status: $game->status(),
            activeUserId: $turn->active->value,
            movesRemaining: $turn->movesRemaining,
            turnState: $turn->state(),
            retreatX: $turn->retreatPosition()?->x,
            retreatY: $turn->retreatPosition()?->y,
            pendingItemState: $turn->pendingItem()?->serialize(),
            turnNumber: $turn->number,
            stateVersion: $game->version()->value,
            dungeonState: $this->dungeons->serialize($game->dungeonSnapshot())
        );

        foreach ($record->players() as $player)
        {
            $hero = $game->heroes()[$player->userId()];

            $player->update(
                $hero->position()->x,
                $hero->position()->y,
                $hero->health()->value,
                $this->inventories->serialize($hero->inventory())
            );
        }
    }

    public function newRecord(NewGame $new): GameRecord
    {
        $record = new GameRecord(
            $this->dungeons->serialize($new->dungeon->snapshot()),
            $new->turn->active->value,
            GameStatus::Active
        );

        foreach ($new->heroes as $userId => $hero)
        {
            new PlayerRecord($record, $userId, $hero->position()->x, $hero->position()->y, $hero->health()->value, $this->inventories->serialize($hero->inventory()));
        }

        return $record;
    }

    private function turn(GameRecord $record): Turn
    {
        $state = $record->turnState();
        $x = $record->retreatPositionX();
        $y = $record->retreatPositionY();
        $retreat = ($x === null || $y === null) ? null : new Position($x, $y);

        if ($state === TurnState::AwaitingAttack && $retreat === null)
        {
            $this->logger->error('Hra {id} bola v boji bez retreat pozície. Používa sa fallback (0,0)', ['id' => $record->id()]);
            $retreat = new Position(0, 0);
        }

        $pendingState = $record->pendingItemState();
        $pending = $pendingState === null ? null : $this->items->deserialize($pendingState);

        return Turn::restore(new PlayerId($record->activeUserId()), $record->movesRemaining(), $state, $retreat, $pending, $record->turnNumber());
    }
}
