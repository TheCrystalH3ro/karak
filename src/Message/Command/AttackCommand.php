<?php

declare(strict_types=1);

namespace App\Message\Command;

use Override;

readonly final class AttackCommand extends ActionCommand
{
    #[Override]
    public function name(): string
    {
        return 'attack';
    }
}
