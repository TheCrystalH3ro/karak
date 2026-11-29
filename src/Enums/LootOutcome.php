<?php

declare(strict_types=1);

namespace App\Enums;

enum LootOutcome: string
{
    case None = 'none';
    case Added = 'added';
    case ChoiceRequired = 'choice_required';
}
