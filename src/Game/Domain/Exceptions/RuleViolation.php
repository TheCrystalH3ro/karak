<?php

declare(strict_types=1);

namespace App\Game\Domain\Exceptions;

use App\Game\Domain\RejectionReason;
use DomainException;

final class RuleViolation extends DomainException
{
    private function __construct(
        public readonly RejectionReason $reason,
        public readonly bool $inconsistentState = false
    )
    {
        parent::__construct($reason->value);
    }

    public static function because(RejectionReason $reason, bool $inconsistentState = false) : self
    {
        return new self($reason, $inconsistentState);
    }
}
