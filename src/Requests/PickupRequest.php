<?php

declare(strict_types=1);

namespace App\Requests;

use Symfony\Component\Validator\Constraints as Assert;

final class PickupRequest
{
    #[Assert\Valid()]
    public ?ItemSlotRequest $discard = null;
}
