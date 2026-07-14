<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Models\HeroRecord;

interface HeroRepositoryInterface
{
    public function get(int $id) : ?HeroRecord;
    public function save(HeroRecord $hero) : void;
    public function persist(HeroRecord $hero) : void;

    public function findByGameSessionAndUser(int $gameSessionId, int $userId) : ?HeroRecord;
}
