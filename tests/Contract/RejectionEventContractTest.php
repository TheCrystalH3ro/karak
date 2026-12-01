<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Entity\Inventory;
use App\Entity\Items\Weapon;
use App\Entity\Tiles\TunnelTile;
use App\Entity\Tokens\ItemToken;
use App\Entity\Tokens\TreasureToken;
use App\Enums\Direction;
use App\Enums\ItemType;
use App\Game\ItemSlot;
use App\Message\Command\AttackCommand;
use App\Message\Command\MoveCommand;
use App\Message\Command\OpenChestCommand;
use App\Message\Command\PickupItemCommand;
use App\Message\Command\ResolveLootCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Uid\Uuid;

final class RejectionEventContractTest extends ContractTestCase
{
    /** @return iterable<string, array{string, string}> scenár, reason */
    public static function cases(): iterable
    {
        yield 'move_blocked' => ['move_blocked', 'movement_blocked'];
        yield 'not_your_turn' => ['not_your_turn', 'not_your_turn'];
        yield 'awaiting_attack' => ['awaiting_attack', 'awaiting_attack'];
        yield 'not_awaiting_attack' => ['not_awaiting_attack', 'not_awaiting_attack'];
        yield 'game_finished' => ['game_finished', 'game_finished'];
        yield 'awaiting_loot_choice' => ['awaiting_loot_choice', 'awaiting_loot_choice'];
        yield 'not_awaiting_loot_choice' => ['not_awaiting_loot_choice', 'not_awaiting_loot_choice'];
        yield 'nothing_to_pick_up' => ['nothing_to_pick_up', 'nothing_to_pick_up'];
        yield 'no_chest' => ['no_chest', 'no_chest'];
        yield 'no_key' => ['no_key', 'no_key'];
        yield 'inventory_full_pickup' => ['inventory_full_pickup', 'inventory_full'];
        yield 'inventory_full_loot' => ['inventory_full_loot', 'inventory_full'];
        yield 'invalid_discard_pickup' => ['invalid_discard_pickup', 'invalid_discard'];
        yield 'invalid_discard_loot' => ['invalid_discard_loot', 'invalid_discard'];
    }

    #[DataProvider('cases')]
    public function testRejectionIsPublishedToTheUserTopic(string $case, string $expectedReason): void
    {
        $command = $this->prepare($case);

        $this->dispatchCommand($command); // obchádza controller, takže zamietne až worker
        $this->drainCommands();
        $updates = $this->publishedUpdates();

        self::assertSame(['CommandRejected'], $this->types($updates));
        self::assertSame($expectedReason, $updates[0]['data']['reason']);
        self::assertTrue($updates[0]['private']);
        self::assertNull($updates[0]['id']);
        self::assertStringEndsWith('/users/' . $command->userId, $updates[0]['topics'][0]);
        $this->assertContract('rejected_' . $case, $updates);
    }

    private function prepare(string $case): object
    {
        $id = Uuid::v4()->toRfc4122();
        $full = new Inventory([new Weapon(1), new Weapon(2)]);
        $ground = fn (object $token) => $this->twoTileMap(['X-1Y0' => $token]);

        switch ($case) {
            case 'move_blocked':
                $map = $this->dungeon(['X0Y0' => new TunnelTile([Direction::North, Direction::South, Direction::West])]);
                [$s, [$a]] = $this->game(1, $map);

                return new MoveCommand($id, $s->getId(), $a->getId(), Direction::East);

            case 'not_your_turn':
            case 'awaiting_attack':
            case 'game_finished':
                [$s, $actor] = $this->scenario($case);

                return new MoveCommand($id, $s->getId(), $actor->getId(), Direction::West);

            case 'awaiting_loot_choice':
                [$s, $actor] = $this->scenario('awaiting_loot_choice');

                return new MoveCommand($id, $s->getId(), $actor->getId(), Direction::West);

            case 'not_awaiting_attack':
                [$s, $actor] = $this->scenario('normal');

                return new AttackCommand($id, $s->getId(), $actor->getId());

            case 'not_awaiting_loot_choice':
                [$s, $actor] = $this->scenario('normal');

                return new ResolveLootCommand(commandId: $id, sessionId: $s->getId(), userId: $actor->getId(), keepNew: false);

            case 'nothing_to_pick_up':
                [$s, [$a]] = $this->game(1, $this->twoTileMap(), -1, 0);

                return new PickupItemCommand($id, $s->getId(), $a->getId());

            case 'no_chest':
                [$s, [$a]] = $this->game(1, $this->twoTileMap(), -1, 0);

                return new OpenChestCommand($id, $s->getId(), $a->getId());

            case 'no_key':
                [$s, [$a]] = $this->game(1, $ground(new TreasureToken(4)), -1, 0);

                return new OpenChestCommand($id, $s->getId(), $a->getId());

            case 'inventory_full_pickup':
            case 'invalid_discard_pickup':
                [$s, [$a], [$h]] = $this->game(1, $ground(new ItemToken(new Weapon(3))), -1, 0);
                $this->giveInventory($h, $full);
                $discard = $case === 'invalid_discard_pickup' ? new ItemSlot(ItemType::Scrolls, 0) : null;

                return new PickupItemCommand(commandId: $id, sessionId: $s->getId(), userId: $a->getId(), discard: $discard);

            case 'inventory_full_loot':
            case 'invalid_discard_loot':
                [$s, [$a], [$h]] = $this->game(1, $this->twoTileMap(), -1, 0);
                $this->giveInventory($h, $full);
                $s->enterLootChoice(new Weapon(3));
                $this->gameSessionRepository->save($s);
                $discard = $case === 'invalid_discard_loot' ? new ItemSlot(ItemType::Weapons, 5) : null;

                return new ResolveLootCommand(commandId: $id, sessionId: $s->getId(), userId: $a->getId(), keepNew: true, discard: $discard);
        }

        throw new \InvalidArgumentException("Neznámy prípad $case");
    }
}
