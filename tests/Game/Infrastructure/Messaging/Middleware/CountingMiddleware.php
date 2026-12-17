<?php

declare(strict_types=1);

namespace App\Tests\Game\Infrastructure\Messaging\Middleware;

use Symfony\Component\Messenger\Envelope;
use Override;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;

final class CountingMiddleware implements MiddlewareInterface
{
    public int $calls = 0;

    public function __construct(
        private readonly mixed $result = null,
        private readonly ?\Closure $effect = null
    ) {}

    #[Override]
    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $this->calls++;

        if ($this->effect !== null)
            ($this->effect)();

        return $envelope->with(new HandledStamp($this->result, 'test'));
    }
}
