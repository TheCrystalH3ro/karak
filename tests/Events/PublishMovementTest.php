<?php

declare(strict_types=1);

namespace App\Tests\Events;

use App\Common\Position;
use App\Entity\Tiles\TunnelTile;
use App\Entity\Tokens\MonsterToken;
use App\Enums\Direction;
use App\Enums\TurnState;
use App\EventHandler\PublishGameEventHandler;
use App\EventHandler\PublishPlayerMovedHandler;
use App\Events\PlayerMovedEvent;
use App\Logger\FakeLogger;
use App\Mercure\FakeHub;
use App\Mercure\GameSessionTopicResolver;
use PHPUnit\Framework\TestCase;

final class PublishMovementTest extends TestCase
{
    public function testPublishesToCorrectTopic() : void
    {
        $hub = new FakeHub("http://localhost:3000/.well-known/mercure");
        $topicResolver = new GameSessionTopicResolver("http://localhost/games");

        $handler = new PublishGameEventHandler($hub, $topicResolver, new FakeLogger());

        $event = new PlayerMovedEvent(
            sessionId: 42,
            commandId: "cmd",
            userId: 5,
            from: new Position(0, 0),
            to: new Position(-1, 0),
            turnState: TurnState::Normal,
            movesRemaining: 4,
        );

        $handler($event);

        $published = $hub->getPublished();

        self::assertCount(1, $published);
        self::assertEquals("http://localhost/games/42", $published[0]->getTopics()[0]);
    }

    public function testPayloadContainsExpectedFields() : void
    {
        $hub = new FakeHub("http://localhost:3000/.well-known/mercure");
        $topicResolver = new GameSessionTopicResolver("http://localhost/games");

        $handler = new PublishGameEventHandler($hub, $topicResolver, new FakeLogger());

        $event = new PlayerMovedEvent(
            sessionId: 42,
            commandId: "cmd",
            userId: 5,
            from: new Position(0, 0),
            to: new Position(-1, 0),
            turnState: TurnState::Normal,
            movesRemaining: 4,
        );

        $handler($event);

        $data = json_decode($hub->getPublished()[0]->getData(), true);

        self::assertEquals(42, $data['sessionId']);
        self::assertEquals(5, $data['userId']);
        self::assertEquals(['x' => -1, 'y' => 0], $data['position']);
        self::assertNull($data['tilePlaced']);
        self::assertNull($data['tokenPlaced']);
    }

    public function testPayloadContainsTileAndTokenWhenPlaced() : void
    {
        $hub = new FakeHub("http://localhost:3000/.well-known/mercure");
        $topicResolver = new GameSessionTopicResolver("http://localhost/games");

        $handler = new PublishGameEventHandler($hub, $topicResolver, new FakeLogger());

        $event = new PlayerMovedEvent(
            sessionId: 42,
            commandId: "cmd",
            userId: 5,
            from: new Position(0, 0),
            to: new Position(-1, 0),
            turnState: TurnState::Normal,
            movesRemaining: 4,
            tilePlaced: new TunnelTile([Direction::East]),
            tokenPlaced: new MonsterToken(5)
        );

        $handler($event);

        $data = json_decode($hub->getPublished()[0]->getData(), true);

        self::assertNotNull($data['tilePlaced']);
        self::assertNotNull($data['tokenPlaced']);

        self::assertEquals('tunnel', $data['tilePlaced']['type']);
        self::assertEquals('monster', $data['tokenPlaced']['type']);
    }
}
