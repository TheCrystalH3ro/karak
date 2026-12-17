<?php

declare(strict_types=1);

namespace App\Game\Application;

final readonly class Subscription
{
    /** @param list<string> $topics */
    public function __construct(
        public string $token,
        public string $hubUrl,
        public array $topics
    ) {}
}
