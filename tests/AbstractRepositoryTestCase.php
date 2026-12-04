<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Models\GameSession;
use App\Entity\Models\HeroRecord;
use App\Entity\Models\User;
use App\Entity\Tiles\TunnelTile;
use App\Entity\Tokens\MonsterToken;
use App\Enums\Direction;
use App\Enums\GameState;
use App\Events\GameEvent;
use App\Game\Infrastructure\Outbox\OutboxRelay;
use App\Records\DungeonRecord;
use App\Repository\GameSessionRepositoryInterface;
use App\Repository\HeroRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Serializer\DungeonSerializer;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Envelope;

abstract class AbstractRepositoryTestCase extends KernelTestCase
{
    private EntityManagerInterface $em;

    protected DungeonSerializer $serializer;

    protected HeroRepositoryInterface $heroRepository;
    protected UserRepositoryInterface $userRepository;
    protected GameSessionRepositoryInterface $gameSessionRepository;

    #[Override]
    protected function setUp(): void
    {
        self::bootKernel();

        $this->em = self::getContainer()->get(\Doctrine\ORM\EntityManagerInterface::class);

        $this->serializer = self::getContainer()->get(DungeonSerializer::class);

        $this->heroRepository = self::getContainer()->get(HeroRepositoryInterface::class);
        $this->userRepository = self::getContainer()->get(UserRepositoryInterface::class);
        $this->gameSessionRepository = self::getContainer()->get(GameSessionRepositoryInterface::class);

        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->em);
        $schemaTool->createSchema($metadata);
    }

    #[Override]
    protected function tearDown(): void
    {
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();

        $schemaTool = new SchemaTool($this->em);

        $schemaTool->dropSchema($metadata);

        parent::tearDown();
    }

    protected function fakeGameSession(array $dungeonState = [], int $activeUserId = 1, GameState $status = GameState::Active, ?GameSessionRepositoryInterface $gameSessionRepository = null) : GameSession
    {
        if (empty($dungeonState))
        {
            $tiles = [
                "X0Y0" => new TunnelTile([
                    Direction::North,
                    Direction::South,
                    Direction::West
                ])
            ];

            $record = new DungeonRecord($tiles, []);

            $dungeonState = $this->serializer->serialize($record);
        }

        $gameSession = new GameSession($dungeonState, $activeUserId, $status);

        if ($gameSessionRepository == null)
            $gameSessionRepository = $this->gameSessionRepository;

        $gameSessionRepository->save($gameSession);
        return $gameSession;
    }

    protected function fakeGameSessionWithSafeMove(int $activeUserId) : GameSession
    {
        $tiles = [
            "X0Y0" => new TunnelTile([
                    Direction::North,
                    Direction::South,
                    Direction::West
                ]),
            "X-1Y0" => new TunnelTile([Direction::East, Direction::West])
        ];

        $record = new DungeonRecord($tiles, []);

        $dungeonState = $this->serializer->serialize($record);

        return $this->fakeGameSession($dungeonState, $activeUserId);
    }

    protected function fakeGameSessionWithMonster(int $activeUserId, int $monsterStrength) : GameSession
    {
        $tiles = [
            "X0Y0" => new TunnelTile([
                    Direction::North,
                    Direction::South,
                    Direction::West
                ]),
            "X-1Y0" => new TunnelTile([Direction::East, Direction::West])
        ];

        $tokens = [
            "X-1Y0" => new MonsterToken($monsterStrength)
        ];

        $record = new DungeonRecord($tiles, $tokens);

        $dungeonState = $this->serializer->serialize($record);

        return $this->fakeGameSession($dungeonState, $activeUserId);
    }

    protected function fakeUser(string $username = "username", string $password = "username", ?UserRepositoryInterface $userRepository = null) : User
    {
        $user = new User($username);
        $user->setPassword($password);

        if ($userRepository == null)
            $userRepository = $this->userRepository;

        $userRepository->save($user);
        return $user;
    }

    protected function fakeHeroRecord(GameSession $gameSession, User $user, int $positionX = 0, int $positionY = 0, int $health = 5, ?HeroRepositoryInterface $heroRepository = null) : HeroRecord
    {
        $heroRecord = new HeroRecord($gameSession, $user, $positionX, $positionY, $health);

        if ($heroRepository == null)
            $heroRepository = $this->heroRepository;

        $heroRepository->save($heroRecord);
        return $heroRecord;
    }

    /** @return list<GameEvent> */
    protected function relayedEvents(): array
    {
        self::getContainer()->get(OutboxRelay::class)->publishPending(1000);

        return array_map(
            fn (Envelope $envelope) => $envelope->getMessage(),
            [...self::getContainer()->get('messenger.transport.realtime')->get()]
        );
    }
}
