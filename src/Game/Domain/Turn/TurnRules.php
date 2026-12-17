<?php

declare(strict_types=1);

namespace App\Game\Domain\Turn;

use App\Game\Domain\GameStatus;
use App\Game\Domain\PlayerId;
use App\Game\Domain\RejectionReason;

final class TurnRules
{
    public static function check(GameStatus $status, PlayerId $active, TurnState $state, PlayerId $by, TurnAction $action): ?RejectionReason
    {
        if ($status !== GameStatus::Active)
            return RejectionReason::GameFinished;

        if (!$active->equals($by))
            return RejectionReason::NotYourTurn;

        $required = $action->requiredState();

        if ($state === $required)
            return null;

        return $state === TurnState::Normal
            ? RejectionReason::expecting($required)
            : RejectionReason::blockedBy($state);
    }
}
