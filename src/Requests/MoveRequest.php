<?php

declare(strict_types=1);

namespace App\Requests;

use App\Enums\Direction;
use Symfony\Component\Validator\Constraints as Assert;

final class MoveRequest
{
    #[Assert\NotBlank]
    #[Assert\Choice(callback: [Direction::class, 'names'])]
    public string $direction;
}
