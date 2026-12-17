<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon\Exceptions;

use App\Game\Domain\Dungeon\InvalidPlacementReason;
use Exception;
use Throwable;

class InvalidPlacementException extends Exception
{
    private readonly InvalidPlacementReason $reason;

    public function __construct(InvalidPlacementReason $reason, string $message = "", int $code = 0, Throwable|null $previous = null)
    {
        $this->reason = $reason;
        parent::__construct($message, $code, $previous);
    }

    public function getReason() : InvalidPlacementReason
    {
        return $this->reason;
    }
}
