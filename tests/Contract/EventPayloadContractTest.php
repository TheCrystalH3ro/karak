<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Common\Position;
use App\Entity\Inventory;
use App\Entity\Items\Key;
use App\Entity\Items\Treasure;
use App\Entity\Items\Weapon;
use App\Entity\Tiles\RoomTile;
use App\Entity\Tokens\ItemToken;
use App\Entity\Tokens\MonsterToken;
use App\Enums\CombatResult;
use App\Enums\Direction;
use App\Enums\LootOutcome;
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
use App\ReadModel\InventoryView;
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

        self::assertSame(5, $event->getTargetUserId());
        self::assertArrayNotHasKey('version', $event->toPayload());
        $this->assertContract('payload_command_rejected', $event->toPayload());
    }
}
