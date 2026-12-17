<?php

declare(strict_types=1);

namespace App\Tests\ReadModel;

use App\Game\Application\Query\GameStateReader;
use App\Game\Application\Query\GameStateView;
use App\Game\Application\Query\GetGameState;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Tiles\TunnelTile;
use App\Game\Domain\Dungeon\Token;
use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use App\Game\Domain\GameId;
use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\Item\Treasure;
use App\Game\Domain\Item\Weapon;
use App\Game\Domain\PlayerId;
use App\Game\Domain\Turn\TurnState;
use App\Game\Infrastructure\Persistence\GameRecord;
use App\Game\Infrastructure\ReadModel\DbalGameStateReader;
use App\Game\Infrastructure\Serializer\DungeonSerializer;
use App\Game\Infrastructure\Serializer\InventorySerializer;
use App\Identity\User;
use App\Tests\AbstractRepositoryTestCase;
use App\Tests\Support\GameFixtures;

final class DbalGameStateReaderTest extends AbstractRepositoryTestCase
{
    use GameFixtures;

    public function testBuildsTheStateForAPlayerOfTheGame(): void
    {
        [$game, $alice, $bob] = $this->game(new MonsterToken(5));

        $state = $this->view($game, $bob)->toArray();

        self::assertSame($game->id(), $state['sessionId']);
        self::assertSame($bob->id(), $state['localUserId']);
        self::assertSame(0, $state['version']);
        self::assertSame('active', $state['status']);
        self::assertSame($alice->id(), $state['activeUserId']);
        self::assertSame([$alice->id(), $bob->id()], $state['turnOrder']);
        self::assertSame('normal', $state['turnState']);
        self::assertSame(4, $state['movesRemaining']);
        self::assertSame(['weapons' => 2, 'scrolls' => 3, 'keys' => 1], $state['inventoryCapacity']);
        self::assertNull($state['pendingItem']);

        [$first, $second] = $state['players'];
        self::assertSame('alice', $first['username']);
        self::assertSame(4, $first['health']);
        self::assertSame(5, $first['maxHealth']);
        self::assertCount(1, $first['inventory']['weapons']);
        self::assertSame(3, $first['treasure']);
        self::assertSame(['x' => -1, 'y' => 0], $second['position']);
    }

    public function testTilesCarryThePublicFormOfTheirToken(): void
    {
        [$game, $alice] = $this->game(new MonsterToken(5, new Weapon(2)));

        $tiles = $this->view($game, $alice)->toArray()['tiles'];
        $withMonster = array_values(array_filter($tiles, fn (array $t) => $t['token'] !== null));

        self::assertCount(2, $tiles);
        self::assertCount(1, $withMonster);
        self::assertSame(['x' => -1, 'y' => 0], $withMonster[0]['position']);
        self::assertSame('monster', $withMonster[0]['token']['type']);
        self::assertSame(5, $withMonster[0]['token']['strength']);
        self::assertArrayNotHasKey('drop', $withMonster[0]['token']);
    }

    public function testPendingItemIsShownOnlyWhileWaitingForALootChoice(): void
    {
        [$game, $alice] = $this->game();
        $pending = new Weapon(3);

        $this->setTurn($game, TurnState::AwaitingLootChoice, pending: $pending);
        self::assertSame($pending->serialize(), $this->view($game, $alice)->toArray()['pendingItem']);

        $this->setTurn($game, TurnState::Normal, pending: $pending);
        self::assertNull($this->view($game, $alice)->toArray()['pendingItem']);
    }

    public function testAnOutsiderAndAnUnknownGameGetsNothing(): void
    {
        [$game] = $this->game();
        $outsider = $this->fakeUser('eve');

        self::assertNull($this->view($game, $outsider));
        self::assertNull($this->reader()->read(new GetGameState(new GameId(99999), new PlayerId($outsider->id()))));
    }

    private function reader(): GameStateReader
    {
        return new DbalGameStateReader($this->em->getConnection(), new DungeonSerializer(), new InventorySerializer());
    }

    /** @return array{0: GameRecord, 1: User, 2: User} */
    private function game(?Token $monster = null): array
    {
        $alice = $this->fakeUser('alice');
        $bob = $this->fakeUser('bob');
        $tokens = $monster === null ? [] : ['X-1Y0' => $monster];

        $game = $this->fakeGameSession($this->dungeonState([
            'X0Y0' => new TunnelTile([Direction::North, Direction::West]),
            'X-1Y0' => new TunnelTile([Direction::East]),
        ], $tokens), $alice->id());

        $this->fakeHeroRecord($game, $alice, 0, 0, 4)->updateInventoryState(
            (new InventorySerializer())->serialize(Inventory::of(new Weapon(1), new Treasure(3)))
        );

        $this->fakeHeroRecord($game, $bob, -1, 0, 5);
        $this->em->flush();

        return [$game, $alice, $bob];
    }

    private function view(GameRecord $game, User $viewer): ?GameStateView
    {
        return $this->reader()->read(new GetGameState(new GameId($game->id()), new PlayerId($viewer->id())));
    }
}
