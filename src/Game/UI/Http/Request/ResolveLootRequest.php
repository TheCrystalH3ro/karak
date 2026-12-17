<?php

declare(strict_types=1);

namespace App\Game\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final class ResolveLootRequest
{
    #[Assert\NotNull()]
    public bool $keepNew;

    #[Assert\Valid()]
    public ?ItemSlotRequest $discard = null;
}
