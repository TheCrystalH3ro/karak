<?php

declare(strict_types=1);

namespace App\Repository\Fake;

use App\Entity\Models\HeroRecord;
use App\Repository\HeroRepositoryInterface;
use Override;

final class FakeHeroRepository implements HeroRepositoryInterface
{
    /**
     * @var array<int, HeroRecord>
     */
    private array $heroes = [];

    private int $lastInsertId = 0;

    #[Override]
    public function get(int $id): ?HeroRecord
    {
        if(!array_key_exists($id, $this->heroes))
            return null;

        return $this->heroes[$id];
    }

    #[Override]
    public function save(HeroRecord $hero): void
    {
        if ($hero->getId() === null)
            $hero->setId($this->lastInsertId++);

        $id = $hero->getId();

        $this->heroes[$id] = $hero;
    }

    #[Override]
    public function persist(HeroRecord $hero): void
    {
        $this->save($hero);
    }

    #[Override]
    public function findByGameSessionAndUser(int $gameSessionId, int $userId): ?HeroRecord
    {
        foreach ($this->heroes as $hero)
        {
            if ($hero->getGameSession()->getId() === $gameSessionId && $hero->getUser()->getId() === $userId)
                return $hero;
        }

        return null;
    }
}
