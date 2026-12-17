<?php

declare(strict_types=1);

namespace App\Game\Domain\Combat;

enum LootOutcome: string
{
    case None = 'none';
    case Added = 'added';
    case ChoiceRequired = 'choice_required';
}
