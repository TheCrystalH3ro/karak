<?php

declare(strict_types=1);

namespace App\Tests\Game\Infrastructure\Persistence;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\GameId;
use App\Game\Domain\NewGame;
use App\Game\Domain\PlayerId;
use App\Game\Infrastructure\Fake\FakeLogger;
use App\Game\Infrastructure\Fake\FakeTileDeck;
use App\Game\Infrastructure\Fake\FakeTokenBag;
use App\Game\Infrastructure\Persistence\DoctrineGameRepository;
use App\Game\Infrastructure\Persistence\GameMapper;
use App\Game\Infrastructure\Serializer\DungeonSerializer;
use App\Game\Infrastructure\Serializer\InventorySerializer;
use App\Game\Infrastructure\Serializer\ItemSerializer;
use App\Tests\AbstractRepositoryTestCase;
use App\Tests\Support\GameFixtures;

final class DoctrineGameRepositoryTest extends AbstractRepositoryTestCase
{
    use GameFixtures;

    public function testUnknownGameIsNotFound(): void
    {
        self::assertNull($this->repository()->get(new GameId(999)));
    }

    public function testCreateAssignsAnIdAndStoresTheStartingState(): void
    {
        [$id, $alice] = $this->created();

        $game = $this->repository()->get($id);

        self::assertSame(1, $game->turn()->number);
        self::assertTrue($game->turn()->active->equals($alice));
        self::assertCount(2, $game->heroes());
        self::assertEquals(new Position(0, 0), $game->heroes()[$alice->value]->position());
        self::assertTrue($game->dungeonSnapshot()->tiles()['X0Y0']->hasOpening(Direction::East));
    }

    public function testSaveDoesNotWriteUntilTheTransactionFlushes(): void
    {
        [$id, $alice] = $this->created();
        $repository = $this->repository();

        $game = $repository->get($id);
        $game->move($alice, Direction::West, new FakeTileDeck(), new FakeTokenBag());
        $repository->save($game);

        $this->em->clear();
        self::assertSame(0, $repository->get($id)->version()->value);

        $game = $repository->get($id);
        $game->move($alice, Direction::West, new FakeTileDeck(), new FakeTokenBag());
        $repository->save($game);
        $this->em->flush();
        $this->em->clear();

        self::assertSame(1, $repository->get($id)->version()->value);
    }

    private function repository(): DoctrineGameRepository
    {
        return new DoctrineGameRepository(
            $this->em,
            new GameMapper(new DungeonSerializer(), new InventorySerializer(), new ItemSerializer(), new FakeLogger())
        );
    }

    /** @return array{0: GameId, 1: PlayerId} */
    private function created(): array
    {
        $alice = $this->fakeUser('alice');
        $bob = $this->fakeUser('bob');

        $id = $this->repository()->create(NewGame::standard([new PlayerId($bob->id()), new PlayerId($alice->id())]));

        return [$id, new PlayerId($alice->id())];
    }
}
