<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Fake;

use App\Game\Application\Port\GameSubscriptions;
use App\Game\Domain\GameId;
use App\Game\Domain\PlayerId;
use App\Game\Application\Subscription;
use Override;

final class FakeGameSubscriptions implements GameSubscriptions
{
    #[Override]
    public function grantTo(GameId $game, PlayerId $player): Subscription
    {
        return new Subscription('token', 'http://hub', ["games/{$game->value}", "games/{$game->value}/users/{$player->value}"]);
    }
}
