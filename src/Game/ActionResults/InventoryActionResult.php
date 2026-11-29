<?php

declare(strict_types=1);

namespace App\Game\ActionResults;

use App\Common\Position;
use App\Entity\Token;
use App\Game\ActionResult;

final readonly class InventoryActionResult implements ActionResult
{
    public function __construct(public Position $position, public ?Token $tokenNow)
    {
    }
}
