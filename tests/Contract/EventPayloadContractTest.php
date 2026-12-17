<?php

declare(strict_types=1);

namespace App\Tests\Contract;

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
use App\Game\Domain\Combat\LootOutcome;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Dungeon\Tiles\RoomTile;
use App\Game\Domain\Dungeon\Tokens\ItemToken;
use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\Item\Key;
use App\Game\Domain\Item\Treasure;
use App\Game\Domain\Item\Weapon;
use App\Game\Domain\RejectionReason;
use App\Game\Domain\Turn\TurnState;
use PHPUnit\Framework\TestCase;

final class EventPayloadContractTest extends TestCase
{
    use ContractSnapshot;

    private const CID = '3f6c1c0e-5b7a-4f1e-9c52-2a8f6d7b1e10';

    private function payload(GameEvent $event, int $version = 7): array
    {
        $event->stamp($version);

        return $event->toPayload();
    }

    public function testPlayerMovedHidesDrop(): void
    {
        $payload = $this->payload(new PlayerMovedEvent(
            1, self::CID, 5, new Position(0, 0), new Position(-1, 0), TurnState::AwaitingAttack, 3,
            new RoomTile([Direction::East, Direction::North]), new MonsterToken(9, new Weapon(2))
        ));

        self::assertArrayNotHasKey('drop', $payload['tokenPlaced']);
        $this->assertContract('payload_player_moved', $payload);
    }

    public function testPlayerMovedWithoutTileAndToken(): void
    {
        $this->assertContract('payload_player_moved_plain', $this->payload(new PlayerMovedEvent(
            1, self::CID, 5, new Position(0, 0), new Position(-1, 0), TurnState::Normal, 3
        )));
    }

    public function testDiceRoll(): void
    {
        $this->assertContract('payload_dice_roll', $this->payload(new DiceRollEvent(1, self::CID, 5, [4, 6])));
    }

    public function testCombatResultVariants(): void
    {
        $this->assertContract('payload_combat_victory_loot_added', $this->payload(new CombatResultEvent(
            1, self::CID, 5, CombatResult::VICTORY, 5, TurnState::Normal, null, new Weapon(2), LootOutcome::Added
        )));
        $this->assertContract('payload_combat_victory_choice_required', $this->payload(new CombatResultEvent(
            1, self::CID, 5, CombatResult::VICTORY, 5, TurnState::AwaitingLootChoice, null, new Weapon(2), LootOutcome::ChoiceRequired
        )));
        $this->assertContract('payload_combat_defeat', $this->payload(new CombatResultEvent(
            1, self::CID, 5, CombatResult::DEFEAT, 4, TurnState::Normal, new Position(0, 0)
        )));
    }

    public function testTurnChanged(): void
    {
        $this->assertContract('payload_turn_changed', $this->payload(new TurnChangedEvent(1, self::CID, 7, TurnState::Normal, 4, 4)));
    }

    public function testInventoryChanged(): void
    {
        $view = InventoryView::of(new Inventory([new Weapon(1)], [], [new Key()], [new Treasure(3)]));

        $this->assertContract('payload_inventory_changed', $this->payload(new InventoryChangedEvent(1, self::CID, 5, $view)));
    }

    public function testTokenChanged(): void
    {
        $this->assertContract('payload_token_changed_item', $this->payload(
            new TokenChangedEvent(1, self::CID, new Position(-1, 0), new ItemToken(new Weapon(1)))
        ));
        $this->assertContract('payload_token_changed_empty', $this->payload(
            new TokenChangedEvent(1, self::CID, new Position(-1, 0), null)
        ));
    }

    public function testCommandRejectedHasNoVersionAndTargetsOneUser(): void
    {
        $event = new CommandRejectedEvent(1, self::CID, 5, 'move', RejectionReason::NotYourTurn);

        self::assertSame(5, $event->targetUserId());
        self::assertArrayNotHasKey('version', $event->toPayload());
        $this->assertContract('payload_command_rejected', $event->toPayload());
    }
}
