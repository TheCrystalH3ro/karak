<?php

declare(strict_types=1);

namespace App\Mercure;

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
}
