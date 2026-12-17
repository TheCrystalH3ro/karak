<?php

declare(strict_types=1);

namespace App\Tests\Game\Infrastructure\Persistence;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\GameStatus;
use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\Item\ItemType;
use App\Game\Domain\Item\Weapon;
use App\Game\Domain\PlayerId;
use App\Game\Domain\Turn\TurnState;
use App\Game\Infrastructure\Fake\FakeLogger;
use App\Game\Infrastructure\Fake\FakeTileDeck;
use App\Game\Infrastructure\Fake\FakeTokenBag;
use App\Game\Infrastructure\Persistence\GameMapper;
use App\Game\Infrastructure\Persistence\GameRecord;
use App\Game\Infrastructure\Serializer\DungeonSerializer;
use App\Game\Infrastructure\Serializer\InventorySerializer;
use App\Game\Infrastructure\Serializer\ItemSerializer;
use App\Identity\User;
use App\Tests\AbstractRepositoryTestCase;
use App\Tests\Support\GameFixtures;
use InvalidArgumentException;

final class GameMapperTest extends AbstractRepositoryTestCase
{
    use GameFixtures;

    public function testRebuildsTheAggregateFromTheRecords(): void
    {
        [$record, $alice, $bob] = $this->record();

        $game = $this->mapper()->toGame($record);

        self::assertSame($record->id(), $game->id()->value);
        self::assertSame(GameStatus::Active, $game->status());
        self::assertSame(0, $game->version()->value);
        self::assertSame($alice->id(), $game->turn()->active->value);
        self::assertSame([$alice->id(), $bob->id()], array_keys($game->heroes()));
        self::assertSame(4, $game->heroes()[$alice->id()]->health()->value);
        self::assertEquals(new Position(-1, 0), $game->heroes()[$bob->id()]->position());
        self::assertCount(1, $game->heroes()[$alice->id()]->inventory()->items(ItemType::Weapons));
        self::assertNotNull($game->dungeonSnapshot()->tokens()['X-1Y0']);
    }

    public function testApplyWritesTheAggregateBackAndSurvivesAReload(): void
    {
        [$record, $alice] = $this->record();
        $mapper = $this->mapper();

        $game = $mapper->toGame($record);
        $game->move(new PlayerId($alice->id()), Direction::West, new FakeTileDeck(), new FakeTokenBag());
        $mapper->apply($game, $record);
        $this->em->flush();
        $this->em->clear();

        $reloaded = $mapper->toGame($this->findGame($record->id()));

        self::assertSame(1, $reloaded->version()->value);
        self::assertSame(TurnState::AwaitingAttack, $reloaded->turn()->state());
        self::assertSame(3, $reloaded->turn()->movesRemaining);
        self::assertEquals(new Position(0, 0), $reloaded->turn()->retreatPosition());
        self::assertEquals(new Position(-1, 0), $reloaded->heroes()[$alice->id()]->position());
    }

    public function testMissingRetreatPositionFallsBackAndIsLogged(): void
    {
        [$record] = $this->record();
        $this->setTurn($record, TurnState::AwaitingAttack);
        $logger = new FakeLogger();

        $game = $this->mapper($logger)->toGame($record);

        self::assertEquals(new Position(0, 0), $game->turn()->retreatPosition());
        self::assertCount(1, $logger->getRecords());
    }

    public function testWaitingForALootChoiceWithoutAnItemIsRejected(): void
    {
        [$record] = $this->record();
        $this->setTurn($record, TurnState::AwaitingLootChoice);

        $this->expectException(InvalidArgumentException::class);

        $this->mapper()->toGame($record);
    }

    private function mapper(?FakeLogger $logger = null): GameMapper
    {
        return new GameMapper(new DungeonSerializer(), new InventorySerializer(), new ItemSerializer(), $logger ?? new FakeLogger());
    }

    /** @return array{0: GameRecord, 1: User, 2: User} */
    private function record(): array
    {
        $alice = $this->fakeUser('alice');
        $bob = $this->fakeUser('bob');
        $record = $this->fakeGameSessionWithMonster($alice->id(), 5);

        $this->fakeHeroRecord($record, $alice, 0, 0, 4)->updateInventoryState(
            (new InventorySerializer())->serialize(Inventory::of(new Weapon(1)))
        );

        $this->fakeHeroRecord($record, $bob, -1, 0, 5);
        $this->em->flush();

        return [$record, $alice, $bob];
    }
}
