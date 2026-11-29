<?php

declare(strict_types=1);

namespace App\Game\Random;

use App\Entity\Item;

final readonly class MonsterDefinition
{
    public function __construct(public int $strength, public ?Item $drop = null)
    {
    }
}
