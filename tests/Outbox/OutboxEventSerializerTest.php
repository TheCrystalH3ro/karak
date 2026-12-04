<?php

declare(strict_types=1);

namespace App\Tests\Outbox;

use App\Common\Position;
use App\Entity\Inventory;
use App\Entity\Items\Key;
use App\Entity\Items\Treasure;
use App\Entity\Items\Weapon;
use App\Entity\Tiles\TunnelTile;
use App\Entity\Tokens\MonsterToken;
use App\Entity\Tokens\TreasureToken;
use App\Enums\CombatResult;
use App\Enums\Direction;
use App\Enums\RejectionReason;
use App\Enums\TurnState;
use App\Events\CombatResultEvent;
use App\Events\CommandRejectedEvent;
use App\Events\DiceRollEvent;
use App\Events\GameEvent;
use App\Events\InventoryChangedEvent;
use App\Events\PlayerMovedEvent;
use App\Events\TokenChangedEvent;
use App\Events\TurnChangedEvent;
use App\Game\Infrastructure\Outbox\PhpOutboxEventSerializer;
use App\ReadModel\InventoryView;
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
        self::assertSame($event->getVersion(), $copy->getVersion());
        self::assertSame($event->toPayload(), $copy->toPayload());
    }
}
