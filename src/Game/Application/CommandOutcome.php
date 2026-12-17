<?php

declare(strict_types=1);

namespace App\Game\Application;

enum CommandOutcome
{
    case Accepted;
    case Rejected;
    case Ignored;
}
