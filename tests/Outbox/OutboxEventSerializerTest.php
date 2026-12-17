<?php

declare(strict_types=1);

namespace App\Tests\Outbox;

use App\Game\Application\Event\CombatResultEvent;
use App\Game\Application\Event\CommandRejectedEvent;
use App\Game\Application\Event\DiceRollEvent;
use App\Game\Application\Event\GameEvent;
use App\Game\Application\Event\InventoryChangedEvent;
use App\Game\Application\Event\PlayerMovedEvent;
use App\Game\Application\Event\TokenChangedEvent;
use App\Game\Application\Event\TurnChangedEvent;
use App\Game\Application\View\InventoryView;
use App\Game\Domain\Combat\CombatResult;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Dungeon\Tiles\TunnelTile;
use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use App\Game\Domain\Dungeon\Tokens\TreasureToken;
use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\Item\Key;
use App\Game\Domain\Item\Treasure;
use App\Game\Domain\Item\Weapon;
use App\Game\Domain\RejectionReason;
use App\Game\Domain\Turn\TurnState;
use App\Game\Infrastructure\Outbox\PhpOutboxEventSerializer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OutboxEventSerializerTest extends TestCase
{

    /** @return iterable<string, array{GameEvent}> */
    public static function events(): iterable
    {
        yield 'combat_result' => [
            new CombatResultEvent(
                1, "cmd-x", 5, CombatResult::DEFEAT,
                4, TurnState::Normal, new Position(0, 1)
            )
        ];

        yield 'command_rejected' => [
            new CommandRejectedEvent(
                2, "cmd-x", 5, "TEST COMMAND",
                RejectionReason::NotYourTurn
            )
        ];

        yield 'dice_roll' => [
            new DiceRollEvent(2, "cmd-x", 5, [2, 3])
        ];

        yield 'inventory_changed' => [
            new InventoryChangedEvent(
                2, "cmd-x", 3,
                InventoryView::of(
                    new Inventory(
                        [new Weapon(1)],
                        [],
                        [new Key()],
                        [new Treasure(3)]
                    )
                )
            )
        ];

        yield 'player_moved' => [
            new PlayerMovedEvent(
                2, "cmd-x", 3,
                new Position(0, 0),
                new Position(1, 0),
                TurnState::AwaitingAttack,
                3,
                new TunnelTile([Direction::West]),
                new TreasureToken(7)
            )
        ];

        yield 'token_changed' => [
            new TokenChangedEvent(
                2, "cmd-x",
                new Position(0, 1),
                new MonsterToken(3)
            )
        ];

        yield 'turn_changed' => [
            new TurnChangedEvent(
                2, "cmd-x", 3,
                TurnState::Normal, 5, 10
            )
        ];
    }


    #[DataProvider('events')]
    public function testRoundTripKeepsIdentityAndPayload(GameEvent $event): void
    {
        if (!$event instanceof CommandRejectedEvent)
            $event->stamp(7);

        $serializer = new PhpOutboxEventSerializer();
        $body = $serializer->serialize($event);
        $copy = $serializer->deserialize($body);

        self::assertStringNotContainsString("\0", $body);
        self::assertSame($event::class, $copy::class);
        self::assertSame($event->eventId, $copy->eventId);
        self::assertSame($event->version(), $copy->version());
        self::assertSame($event->toPayload(), $copy->toPayload());
    }
}
