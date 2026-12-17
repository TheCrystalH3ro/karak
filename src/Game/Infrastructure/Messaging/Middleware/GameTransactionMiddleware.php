<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Messaging\Middleware;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Envelope;
use Override;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;

final class GameTransactionMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em
    ) {}

    #[Override]
    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        if (HandledCommand::from($envelope) === null)
            return $stack->next()->handle($envelope, $stack);

        return $this->em->wrapInTransaction(fn () => $stack->next()->handle($envelope, $stack));
    }
}
