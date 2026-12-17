<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Messaging\Middleware;

use App\Game\Application\CommandOutcome;
use App\Game\Application\Port\ProcessedCommands;
use Symfony\Component\Messenger\Envelope;
use Override;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;

final class IdempotencyMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ProcessedCommands $processed
    ) {}

    #[Override]
    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $command = HandledCommand::from($envelope);

        if ($command === null)
            return $stack->next()->handle($envelope, $stack);

        if ($this->processed->has($command->commandId))
            return $envelope;

        $envelope = $stack->next()->handle($envelope, $stack);

        if ($this->outcomeOf($envelope) === CommandOutcome::Accepted)
        {
            $this->processed->add($command->commandId);
        }

        return $envelope;
    }

    private function outcomeOf(Envelope $envelope): ?CommandOutcome
    {
        $result = $envelope->last(HandledStamp::class)?->getResult();

        return $result instanceof CommandOutcome ? $result : null;
    }
}
