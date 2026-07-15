<?php

declare(strict_types=1);

namespace App\Repository\Fake;

use App\Entity\Models\GameSession;
use App\Enums\GameState;
use App\Repository\GameSessionRepositoryInterface;
use Override;

final class FakeGameSessionRepository implements GameSessionRepositoryInterface
{
    /**
     * @var array<int, GameSession>
     */
    private array $sessions = [];

    private int $lastInsertId = 1;

    #[Override]
    public function get(int $id): ?GameSession
    {
        if(!array_key_exists($id, $this->sessions))
            return null;

        return $this->sessions[$id];
    }

    #[Override]
    public function save(GameSession $session): void
    {
        if ($session->getId() === null)
            $session->setId($this->lastInsertId++);

        $id = $session->getId();

        $this->sessions[$id] = $session;
    }

    #[Override]
    public function persist(GameSession $session): void
    {
        $this->save($session);
    }

    #[Override]
    public function findActiveByUserId(int $userId): ?GameSession
    {
        foreach($this->sessions as $session)
        {
            if ($session->getGameStatus() != GameState::Active)
                continue;

            foreach($session->getHeroRecords() as $heroRecord)
            {
                if ($heroRecord->getUser()->getId() === $userId)
                    return $session;
            }
        }

        return null;
    }
}
