<?php

declare(strict_types=1);

namespace App\Game\Application;

use App\Game\Application\Exceptions\NotInGame;
use App\Game\Application\Port\GameAccess;
use App\Game\Application\Port\GameSubscriptions;
use App\Game\Domain\GameId;
use App\Game\Domain\PlayerId;

final class SubscribeToGame
{
    public function __construct(
        private readonly GameAccess $access,
        private readonly GameSubscriptions $subscriptions
    ) {}

    /** @throws NotInGame */
    public function __invoke(GameId $game, PlayerId $player): Subscription
    {
        if (!$this->access->isPlayer($game, $player))
            throw new NotInGame();

        return $this->subscriptions->grantTo($game, $player);
    }
}
