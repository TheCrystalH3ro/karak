<?php

declare(strict_types=1);

namespace App\Game\Application\Exceptions;

use App\Game\Domain\RejectionReason;
use RuntimeException;

final class CommandNotAllowed extends RuntimeException
{
    public function __construct(public readonly RejectionReason $reason)
    {
        return parent::__construct($reason->value);
    }
}
