<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Models\GameSession;
use App\Enums\GameState;
use App\Enums\RejectionReason;
use App\Enums\TurnState;

final class TurnGuard
{
    public function check(GameSession $session, int $userId, array $acceptedStates): ?RejectionReason
    {
        if ($session->getGameStatus() !== GameState::Active)
            return RejectionReason::GameFinished;

        if ($session->getActiveUserId() !== $userId)
            return RejectionReason::NotYourTurn;

        $state = $session->getTurnState();

        if (in_array($state, $acceptedStates, true))
            return null;

        return $state === TurnState::Normal ? RejectionReason::expecting($acceptedStates[0]) : RejectionReason::blockedBy($state);
    }
}
