<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Messaging;

use Throwable;

class LockAcquisitionException extends \RuntimeException
{
    private readonly int $sessionId;

    public function __construct(int $sessionId, string $message = "", int $code = 0, Throwable|null $previous = null)
    {
        $this->sessionId = $sessionId;
        parent::__construct($message, $code, $previous);
    }

    public function getSessionId() : int
    {
        return $this->sessionId;
    }
}
