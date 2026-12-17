<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\DungeonSnapshot;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Dungeon\Tile;
use App\Game\Domain\Dungeon\Tiles\TunnelTile;
use App\Game\Domain\Dungeon\Token;
use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use App\Game\Domain\GameStatus;
use App\Game\Domain\Hero\Hero;
use App\Game\Domain\Item\Item;
use App\Game\Domain\Turn\TurnState;
use App\Game\Infrastructure\Persistence\GameMapper;
use App\Game\Infrastructure\Persistence\GameRecord;
use App\Game\Infrastructure\Persistence\PlayerRecord;
use App\Game\Infrastructure\Serializer\DungeonSerializer;
use App\Identity\User;
use App\Identity\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Container;

trait GameFixtures
{
    abstract protected static function getContainer(): Container;

    private function fixtureEm(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }

    /**
     * @param array<string, Tile> $tiles
     * @param array<string, Token> $tokens
    */
    protected function dungeonState(array $tiles, array $tokens = []): array
    {
        return self::getContainer()->get(DungeonSerializer::class)->serialize(new DungeonSnapshot($tiles, $tokens));
    }

    protected function fakeGameSession(array $dungeonState = [], int $activeUserId = 1, GameStatus $status = GameStatus::Active): GameRecord
    {
        if ($dungeonState === [])
        {
            $dungeonState = $this->dungeonState([
                'X0Y0' => new TunnelTile([Direction::North, Direction::South, Direction::West])
            ]);
        }

        $record = new GameRecord($dungeonState, $activeUserId, $status);
        $this->fixtureEm()->persist($record);
        $this->fixtureEm()->flush();

        return $record;
    }

    protected function fakeGameSessionWithSafeMove(int $activeUserId): GameRecord
    {
        return $this->fakeGameSession($this->dungeonState([
            'X0Y0' => new TunnelTile([Direction::North, Direction::South, Direction::West]),
            'X-1Y0' => new TunnelTile([Direction::East, Direction::West])
        ]), $activeUserId);
    }

    protected function fakeGameSessionWithMonster(int $activeUserId, int $monsterStrength): GameRecord
    {
        return $this->fakeGameSession($this->dungeonState([
            'X0Y0' => new TunnelTile([Direction::North, Direction::South, Direction::West]),
            'X-1Y0' => new TunnelTile([Direction::East, Direction::West])
        ], [
            'X-1Y0' => new MonsterToken($monsterStrength)
        ]), $activeUserId);
    }

    protected function fakeUser(string $username = 'username', string $password = 'username'): User
    {
        $user = new User($username);
        $user->setPassword($password);
        self::getContainer()->get(UserRepository::class)->save($user);

        return $user;
    }

    protected function fakeHeroRecord(GameRecord $game, User $user, int $positionX = 0, int $positionY = 0, int $health = 5): PlayerRecord
    {
        $player = new PlayerRecord($game, $user->id(), $positionX, $positionY, $health);
        $this->fixtureEm()->persist($player);
        $this->fixtureEm()->flush();

        return $player;
    }

    protected function findGame(int $id): GameRecord
    {
        return $this->fixtureEm()->find(GameRecord::class, $id);
    }

    protected function heroOf(PlayerRecord $player): Hero
    {
        return self::getContainer()->get(GameMapper::class)->hero($player);
    }

    protected function setTurn(GameRecord $game, TurnState $state, ?Position $retreat = null, ?Item $pending = null, ?int $moveCount = null): void
    {
        $game->updateState(
            status: $game->gameStatus(),
            activeUserId: $game->activeUserId(),
            movesRemaining: $moveCount ?? $game->movesRemaining(),
            turnState: $state,
            retreatX: $retreat?->x,
            retreatY: $retreat?->y,
            pendingItemState: $pending?->serialize(),
            turnNumber: $game->turnNumber(),
            stateVersion: $game->stateVersion(),
            dungeonState: $game->dungeonState()
        );

        $this->fixtureEm()->flush();
    }

    protected function setGameStatus(GameRecord $game, GameStatus $status): void
    {
        $game->updateState(
            status: $status,
            activeUserId: $game->activeUserId(),
            movesRemaining: $game->movesRemaining(),
            turnState: $game->turnState(),
            retreatX: $game->retreatPositionX(),
            retreatY: $game->retreatPositionY(),
            pendingItemState: $game->pendingItemState(),
            turnNumber: $game->turnNumber(),
            stateVersion: $game->stateVersion(),
            dungeonState: $game->dungeonState()
        );

        $this->fixtureEm()->flush();
    }
}
