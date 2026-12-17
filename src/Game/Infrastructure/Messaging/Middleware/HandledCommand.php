<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Messaging\Middleware;

use App\Game\Application\Command\ActionCommand;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;

final class HandledCommand
{
    public static function from(Envelope $envelope): ?ActionCommand
    {
        $message = $envelope->getMessage();

        return $message instanceof ActionCommand && $envelope->last(ReceivedStamp::class) !== null ? $message : null;
    }
}
