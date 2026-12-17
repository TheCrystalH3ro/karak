<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Dungeon\Tiles\RoomTile;
use App\Game\Domain\Dungeon\Tiles\TunnelTile;
use App\Game\Domain\GameStatus;
use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\Item\Weapon;
use App\Game\Domain\Turn\TurnState;
use App\Game\Infrastructure\Fake\FakeHub;
use App\Game\Infrastructure\Outbox\OutboxRelay;
use App\Game\Infrastructure\Persistence\GameRecord;
use App\Game\Infrastructure\Persistence\PlayerRecord;
use App\Game\Infrastructure\Serializer\InventorySerializer;
use App\Identity\User;
use App\Tests\AbstractWebRequestTestCase;
use App\Tests\Support\GameFixtures;
use InvalidArgumentException;
use Override;
use PHPUnit\Framework\Assert;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;

abstract class ContractTestCase extends AbstractWebRequestTestCase
{
    use ContractSnapshot;
    use GameFixtures;

    private int $seenUpdates = 0;
    private int $lastVersion = 0;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
    }

    /** @return array<mixed> */
    protected function json(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }

    protected function snapshotResponse(string $name) : void
    {
        $body = $this->json();
        unset($body['error']['message']);

        $this->assertContract($name, ['status' => $this->client->getResponse()->getStatusCode(), 'body' => $body]);
    }

    protected function path(GameRecord $session, string $endpoint): string
    {
        return "/api/{$session->id()}/$endpoint";
    }

    protected function twoTileMap(array $tokens = []): array
    {
        return $this->dungeonState([
            'X0Y0' => new TunnelTile([Direction::North, Direction::East, Direction::South, Direction::West]),
            'X-1Y0' => new RoomTile([Direction::East, Direction::West]),
        ], $tokens);
    }

    /** @return array{0: GameRecord, 1: list<User>, 2: array<string|int, PlayerRecord>} */
    protected function game(int $players, array $dungeonState, int $x = 0, int $y = 0) : array
    {
        $users = [];

        $usernames = ['alice', 'bob', 'carol'];
        $uniqueNameCount = count($usernames);

        for ($i = 0; $i < $players; $i++)
        {
            $suffix = $i < $uniqueNameCount ? "" : "(" . ($i / $uniqueNameCount). ")";

            $users[] = $this->fakeUser($usernames[$i % $uniqueNameCount] . $suffix);
        }

        $session = $this->fakeGameSession($dungeonState, $users[0]->id());
        $heroes = array_map(fn (User $u) => $this->fakeHeroRecord($session, $u, $x, $y), $users);

        return [$session, $users, $heroes];
    }

    protected function giveInventory(PlayerRecord $hero, Inventory $inventory): void
    {
        $hero->updateInventoryState(self::getContainer()->get(InventorySerializer::class)->serialize($inventory));
        $this->em->flush();
    }

    protected function setHeroHealth(PlayerRecord $hero, int $health): void
    {
        $hero->update($hero->positionX(), $hero->positionY(), $health, $hero->inventoryState());
        $this->em->flush();
    }

    /** @return array{0: GameRecord, 1: User}  */
    protected function scenario(string $name): array
    {
        [$session, [$alice, $bob]] = $this->game(2, $this->twoTileMap());

        switch ($name)
        {
            case 'normal':
                return [$session, $alice];
            case 'not_your_turn':
                return [$session, $bob];
            case 'awaiting_attack':
                $this->setTurn($session, TurnState::AwaitingAttack, new Position(0, 0));
                break;
            case 'awaiting_loot_choice':
                $this->setTurn($session, TurnState::AwaitingLootChoice, pending: new Weapon(1));
                break;
            case 'game_finished':
                $this->setGameStatus($session, GameStatus::Finished);
                break;
            default:
                throw new InvalidArgumentException("Neznámy scenár '$name'");
        }

        return [$session, $alice];
    }

    protected function transport(string $name = "async") : ?object
    {
        return self::getContainer()->get('messenger.transport.' . $name);
    }

    /** @return list<object> */
    protected function queuedCommands(): array
    {
        return array_map(
            fn ($envelope) => $envelope->getMessage(),
            [...$this->transport()->get()]
        );
    }

    protected function dispatchCommand(object $command): void
    {
        self::getContainer()->get(MessageBusInterface::class)->dispatch($command);
    }

    protected function act(User $user, string $path, array $body = []): array
    {
        $this->authRequest($user, 'POST', $path, $body);
        self::assertResponseStatusCodeSame(202);
        $this->drainCommands();

        return $this->publishedUpdates();
    }

    protected function drainTransport(string $name): int
    {
        $transport = self::getContainer()->get("messenger.transport.$name");
        $bus = self::getContainer()->get(MessageBusInterface::class);
        $handled = 0;

        foreach ($transport->get() as $envelope)
        {
            $bus->dispatch($envelope->with(new ReceivedStamp($name)));
            $transport->ack($envelope);
            $handled++;
        }

        return $handled;
    }

    protected function drainCommands(): int
    {
        return $this->drainTransport('async');
    }

    /**
     * @return list<array{topics: list<string>, private: bool, id: ?string, data: array<mixed>}>
     */
    protected function publishedUpdates(): array
    {
        $container = self::getContainer();

        $container->get(OutboxRelay::class)->publishPending(1000);
        $this->drainTransport('realtime');

        $hub = $container->get(HubInterface::class);
        Assert::assertInstanceOf(FakeHub::class, $hub, 'when@test: HubInterface musí byť naviazaný na App\Mercure\FakeHub.');

        $all = $hub->getPublished();
        $updates = array_slice($all, $this->seenUpdates);
        $this->seenUpdates = count($all);

        $described = array_map(static fn (Update $u) => [
            'topics' => $u->getTopics(),
            'private' => $u->isPrivate(),
            'id' => $u->getId(),
            'data' => json_decode($u->getData(), true, 512, JSON_THROW_ON_ERROR),
        ], $updates);

        foreach ($described as $update)
        {
            $version = $update['data']['version'] ?? null;

            if ($version === null)
                continue;

            Assert::assertSame($this->lastVersion + 1, $version, 'Medzera alebo nesprávne poradie vo version.');
            $this->lastVersion = $version;
        }

        return $described;
    }

    /** @return list<string> */
    protected function types(array $updates): array
    {
        return array_map(static fn (array $u) => $u['data']['eventType'], $updates);
    }

    /** @return array{code: string, fields?: array<string, string>} */
    protected function error(): array
    {
        $error = $this->json()['error'];
        unset($error['message']);

        return $error;
    }
}
