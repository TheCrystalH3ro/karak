<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Persistence;

use App\Game\Domain\GameId;
use App\Game\Domain\Game;
use App\Game\Domain\GameRepository;
use App\Game\Domain\NewGame;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Override;

final class DoctrineGameRepository implements GameRepository
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GameMapper $mapper
    ) {}

    #[Override]
    public function get(GameId $id): ?Game
    {
        $record = $this->em->find(GameRecord::class, $id->value);

        return $record === null ? null : $this->mapper->toGame($record);
    }

    #[Override]
    public function save(Game $game): void
    {
        $record = $this->em->find(GameRecord::class, $game->id()->value) ?? throw new LogicException('Hra '. $game->id()->value . ' neexistuje.');

        $this->mapper->apply($game, $record);
        $this->em->persist($record);
    }

    #[Override]
    public function create(NewGame $new): GameId
    {
        $record = $this->mapper->newRecord($new);

        $this->em->persist($record);
        $this->em->flush();

        return new GameId($record->id());
    }
}
