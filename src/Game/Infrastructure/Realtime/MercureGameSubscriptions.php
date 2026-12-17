<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Realtime;

use App\Game\Application\Port\GameSubscriptions;
use App\Game\Domain\GameId;
use App\Game\Domain\PlayerId;
use App\Game\Application\Subscription;
use Override;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Jwt\TokenFactoryInterface;

final class MercureGameSubscriptions implements GameSubscriptions
{
    public function __construct(
        private readonly TokenFactoryInterface $tokenFactory,
        private readonly HubInterface $hub,
        private readonly GameSessionTopicResolver $topics
    ) {}

    #[Override]
    public function grantTo(GameId $game, PlayerId $player): Subscription
    {
        $topics = [
            $this->topics->resolve($game->value),
            $this->topics->resolveForUser($game->value, $player->value)
        ];

        return new Subscription($this->tokenFactory->create(subscribe: $topics), $this->hub->getPublicUrl(), $topics);
    }
}
