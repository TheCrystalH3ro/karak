<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Fake;

use Override;
use Psr\Log\NullLogger;
use Stringable;

final class FakeLogger extends NullLogger
{
    /**
     * @var array<array{level: string, message: string}>
     */
    private array $records = [];

    #[Override]
    public function log($level, string|Stringable $message, array $context = []): void
    {
        $this->records[] = ['level' => $level, 'message' => (string) $message];
    }

    /**
     * @return array<array{level: string, message: string}>
     */
    public function getRecords() : array
    {
        return $this->records;
    }
}
