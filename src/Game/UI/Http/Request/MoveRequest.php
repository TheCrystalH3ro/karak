<?php

declare(strict_types=1);

namespace App\Game\UI\Http\Request;

use App\Game\Domain\Dungeon\Direction;
use Symfony\Component\Validator\Constraints as Assert;

final class MoveRequest
{
    #[Assert\NotBlank]
    #[Assert\Choice(callback: [Direction::class, 'names'])]
    public string $direction;
}
