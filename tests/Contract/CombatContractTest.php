<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\Item\Item;
use App\Game\Domain\Item\Weapon;
use App\Game\Infrastructure\Persistence\GameRecord;
use App\Identity\User;

final class CombatContractTest extends ContractTestCase
{
    /**
     * Hráč vstúpi na preskúmanú dlaždicu s monštrom a čaká na útok.
     * Kocky (FakeDice) dávajú vždy 12: sila 1 = výhra, 12 = remíza, 20 = prehra.
     *
     * @return array{0: GameRecord, 1: User}
     */
    private function monsterGame(int $strength, ?Item $drop = null, ?Inventory $inventory = null): array
    {
        [$session, [$alice], [$hero]] = $this->game(1, $this->twoTileMap(['X-1Y0' => new MonsterToken($strength, $drop)]));

        if ($inventory !== null)
            $this->giveInventory($hero, $inventory);

        $moved = $this->act($alice, $this->path($session, 'move'), ['direction' => 'West']);
        self::assertSame(['PlayerMoved'], $this->types($moved));
        self::assertSame('awaiting_attack', $moved[0]['data']['turnState']);
        self::assertNull($moved[0]['data']['tokenPlaced']); // dlaždica nie je nová

        return [$session, $alice];
    }

    public function testAttackAcceptedContract(): void
    {
        [$session, $alice] = $this->monsterGame(1);

        $this->authRequest($alice, 'POST', $this->path($session, 'attack'));

        self::assertResponseStatusCodeSame(202);
        $this->snapshotResponse('attack_202');
    }

    public function testAttackBodyIsOptional(): void
    {
        [$session, $alice] = $this->scenario('awaiting_attack');

        $this->client->request('POST', $this->path($session, 'attack'), [], [], $this->authHeaders($alice));

        self::assertResponseStatusCodeSame(202);
    }

    public function testVictoryWithoutDrop(): void
    {
        [$session, $alice] = $this->monsterGame(1);

        $updates = $this->act($alice, $this->path($session, 'attack'));

        self::assertSame(['DiceRoll', 'CombatResult', 'TokenChanged', 'TurnChanged'], $this->types($updates));
        self::assertSame([6, 6], $updates[0]['data']['rolls']);
        self::assertSame('victory', $updates[1]['data']['result']);
        self::assertNull($updates[1]['data']['loot']);
        self::assertNull($updates[1]['data']['newPosition']);
        self::assertNull($updates[2]['data']['token']);
        $this->assertContract('events_attack_victory_no_drop', $updates);
    }

    public function testVictoryWithDropAndFreeSlot(): void
    {
        [$session, $alice] = $this->monsterGame(1, new Weapon(2));

        $updates = $this->act($alice, $this->path($session, 'attack'));

        self::assertSame(['DiceRoll', 'CombatResult', 'TokenChanged', 'InventoryChanged', 'TurnChanged'], $this->types($updates));
        self::assertSame('added', $updates[1]['data']['loot']['outcome']);
        self::assertSame('normal', $updates[1]['data']['turnState']);
        self::assertSame([['type' => 'weapon', 'bonus' => 2]], $updates[3]['data']['inventory']['weapons']);
        $this->assertContract('events_attack_victory_loot_added', $updates);
    }

    public function testVictoryWithDropAndFullInventoryWaitsForChoice(): void
    {
        [$session, $alice] = $this->monsterGame(1, new Weapon(3), new Inventory([new Weapon(1), new Weapon(2)]));

        $updates = $this->act($alice, $this->path($session, 'attack'));

        self::assertSame(['DiceRoll', 'CombatResult', 'TokenChanged'], $this->types($updates)); // ťah pokračuje
        self::assertSame('choice_required', $updates[1]['data']['loot']['outcome']);
        self::assertSame('awaiting_loot_choice', $updates[1]['data']['turnState']);
        $this->assertContract('events_attack_victory_choice_required', $updates);
    }

    public function testDrawReturnsHeroWithoutDamage(): void
    {
        [$session, $alice] = $this->monsterGame(12);

        $updates = $this->act($alice, $this->path($session, 'attack'));

        self::assertSame(['DiceRoll', 'CombatResult', 'TurnChanged'], $this->types($updates));
        self::assertSame('draw', $updates[1]['data']['result']);
        self::assertSame(5, $updates[1]['data']['heroHealth']);
        self::assertSame(['x' => 0, 'y' => 0], $updates[1]['data']['newPosition']);
        $this->assertContract('events_attack_draw', $updates);
    }

    public function testDefeatCostsOneHealth(): void
    {
        [$session, $alice] = $this->monsterGame(20);

        $updates = $this->act($alice, $this->path($session, 'attack'));

        self::assertSame(['DiceRoll', 'CombatResult', 'TurnChanged'], $this->types($updates));
        self::assertSame('defeat', $updates[1]['data']['result']);
        self::assertSame(4, $updates[1]['data']['heroHealth']);
        self::assertSame(['x' => 0, 'y' => 0], $updates[1]['data']['newPosition']);
        $this->assertContract('events_attack_defeat', $updates);
    }
}
