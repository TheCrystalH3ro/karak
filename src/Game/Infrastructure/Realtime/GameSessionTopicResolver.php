<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Realtime;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class GameSessionTopicResolver
{
    public function __construct(
        #[Autowire('%env(MERCURE_TOPIC_BASE_URL)%')]
        private readonly string $baseUrl
    ) {
    }

    public function resolve(int $sessionId) : string
    {
        return sprintf("%s/%d", $this->baseUrl, $sessionId);
    }

    public function resolveForUser(int $sessionId, int $userId): string
    {
        return sprintf("%s/%d/users/%d", $this->baseUrl, $sessionId, $userId);
    }
}
