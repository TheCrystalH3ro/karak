<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Fake;

use App\Game\Domain\Game;
use App\Game\Domain\GameId;
use App\Game\Domain\GameRepository;
use App\Game\Domain\GameStatus;
use App\Game\Domain\NewGame;
use App\Game\Domain\Version;
use Override;

final class InMemoryGameRepository implements GameRepository
{
    /** @var array<int, Game> */
    private array $games = [];

    public int $saveCount = 0;

    private int $lastId = 100;

    public function add(Game $game): void
    {
        $this->games[$game->id()->value] = $game;
    }

    #[Override]
    public function get(GameId $id): ?Game
    {
        return $this->games[$id->value] ?? null;
    }

    #[Override]
    public function save(Game $game): void
    {
        $this->games[$game->id()->value] = $game;
        $this->saveCount++;
    }

    #[Override]
    public function create(NewGame $new): GameId
    {
        $id = new GameId(++$this->lastId);
        $this->games[$id->value] = Game::reconstitute($id, GameStatus::Active, Version::initial(), $new->turn, $new->heroes, $new->dungeon);

        return $id;
    }
}
