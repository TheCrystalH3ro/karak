<?php

declare(strict_types=1);

namespace App\Exceptions\Reason;

enum InvalidPlacementReason
{
   case OCCUPIED;
   case NO_ENTRANCE;
   case NO_EXIT;
   case NOT_FOUND;
}