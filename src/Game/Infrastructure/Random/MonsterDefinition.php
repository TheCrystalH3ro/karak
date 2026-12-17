<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Random;

use App\Game\Domain\Item\Item;

final readonly class MonsterDefinition
{
    public function __construct(public int $strength, public ?Item $drop = null)
    {
    }
}
