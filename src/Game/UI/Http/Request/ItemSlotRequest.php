<?php

declare(strict_types=1);

namespace App\Game\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final class ItemSlotRequest
{
    #[Assert\Choice(choices: ['weapons', 'scrolls', 'keys'])]
    public string $type;

    #[Assert\PositiveOrZero]
    public int $index;
}
