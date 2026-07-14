<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Models\GameSession;
use App\Entity\Models\HeroRecord;
use App\Entity\Models\User;
use App\Entity\Tiles\TunnelTile;
use App\Enums\Direction;
use App\Enums\GameState;
use App\Records\DungeonRecord;
use App\Repository\GameSessionRepositoryInterface;
use App\Repository\HeroRepositoryInterface;
use App\Repository\ProcessedCommandRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Serializer\DungeonSerializer;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Override;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class AbstractWebRequestTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected EntityManagerInterface $em;

    private ?DungeonSerializer $serializer = null;

    protected HeroRepositoryInterface $heroRepository;
    protected UserRepositoryInterface $userRepository;
    protected GameSessionRepositoryInterface $gameSessionRepository;
    protected ProcessedCommandRepositoryInterface $commandRepository;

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

            if ($this->serializer == null)
                $this->serializer = self::getContainer()->get(DungeonSerializer::class);

            $dungeonState = $this->serializer->serialize($record);
        }

        $gameSession = new GameSession($dungeonState, $activeUserId, $status);

        if ($gameSessionRepository == null)
            $gameSessionRepository = $this->gameSessionRepository;

        $gameSessionRepository->save($gameSession);
        return $gameSession;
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

    protected function createToken(User $user) : string
    {
        $jwtManager = self::getContainer()->get(JWTTokenManagerInterface::class);
        return $jwtManager->create($user);
    }

    protected function authHeaders(User $user) : array
    {
        $token = $this->createToken($user);

        return ['HTTP_AUTHORIZATION' => 'Bearer ' . $token];
    }

    protected function authRequest(User $user, string $method, string $endpoint, array $content = [])
    {
        $this->client->jsonRequest($method, $endpoint, $content, $this->authHeaders($user));
    }

    #[Override]
    protected function setUp(): void
    {
        $this->client = self::createClient();

        $this->em = self::getContainer()->get(\Doctrine\ORM\EntityManagerInterface::class);

        $metadata = $this->em->getMetadataFactory()->getAllMetadata();

        $schemaTool = new SchemaTool($this->em);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $this->heroRepository = self::getContainer()->get(HeroRepositoryInterface::class);
        $this->userRepository = self::getContainer()->get(UserRepositoryInterface::class);
        $this->gameSessionRepository = self::getContainer()->get(GameSessionRepositoryInterface::class);
        $this->commandRepository = self::getContainer()->get(ProcessedCommandRepositoryInterface::class);
    }

    #[Override]
    protected function tearDown(): void
    {
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();

        $schemaTool = new SchemaTool($this->em);

        $schemaTool->dropSchema($metadata);

        parent::tearDown();
    }
}
