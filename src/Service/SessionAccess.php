<?php

declare(strict_types=1);

namespace App\Service;

use App\Api\ApiException;
use App\Api\ErrorCode;
use App\Entity\Models\HeroRecord;
use App\Repository\HeroRepositoryInterface;

final class SessionAccess
{
    public function __construct(private readonly HeroRepositoryInterface $heroRepository)
    {
    }

    public function requireHero(int $sessionId, int $userId): HeroRecord
    {
        return $this->heroRepository->findByGameSessionAndUser($sessionId, $userId) ?? throw ApiException::of(ErrorCode::NotInSession);
    }
}
