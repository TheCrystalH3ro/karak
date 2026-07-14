<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Models\GameSession;

interface GameSessionRepositoryInterface
{
    public function get(int $id) : ?GameSession;
    public function save(GameSession $session) : void;
    public function persist(GameSession $session) : void;
    public function findActiveByUserId(int $userId) : ?GameSession;
}
