<?php

declare(strict_types=1);

namespace App\Tests\Game\Application;

use App\Game\Application\Exceptions\NotInGame;
use App\Game\Application\Port\GameSubscriptions;
use App\Game\Application\SubscribeToGame;
use App\Game\Application\TurnView;
use App\Game\Domain\GameId;
use App\Game\Domain\GameStatus;
use App\Game\Domain\PlayerId;
use App\Game\Domain\Turn\TurnState;
use App\Game\Infrastructure\Fake\FakeGameSubscriptions;
use App\Game\Infrastructure\Fake\InMemoryGameAccess;
use PHPUnit\Framework\TestCase;

final class SubscribeToGameTest extends TestCase
{
    public function testAPlayerOfTheGameGetsASubscription(): void
    {
        $access = new InMemoryGameAccess();
        $access->add(new GameId(7), new PlayerId(1), new TurnView(GameStatus::Active, new PlayerId(1), TurnState::Normal));

        $subscription = (new SubscribeToGame($access, $this->subscriptions()))(new GameId(7), new PlayerId(1));

        self::assertSame('token', $subscription->token);
        self::assertSame(['games/7', 'games/7/users/1'], $subscription->topics);
    }

    public function testAnOutsiderIsRejected(): void
    {
        $this->expectException(NotInGame::class);

        (new SubscribeToGame(new InMemoryGameAccess(), $this->subscriptions()))(new GameId(7), new PlayerId(1));
    }

    private function subscriptions(): GameSubscriptions
    {
        return new FakeGameSubscriptions();
    }
}
