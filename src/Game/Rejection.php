<?php

declare(strict_types=1);

namespace App\Game;

use App\Enums\RejectionReason;

final readonly class Rejection
{
    public function __construct(public RejectionReason $reason)
    {
    }
}
