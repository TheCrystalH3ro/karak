<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Models\GameSession;
use App\Entity\Models\HeroRecord;
use App\Entity\Models\User;
use App\Enums\GameState;
use App\Repository\GameSessionRepositoryInterface;
use App\Repository\HeroRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Override;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class AbstractWebRequestTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    private EntityManagerInterface $em;

    protected HeroRepositoryInterface $heroRepository;
    protected UserRepositoryInterface $userRepository;
    protected GameSessionRepositoryInterface $gameSessionRepository;

    protected function fakeGameSession(array $dungeonState = [], int $activeUserId = 1, GameState $status = GameState::Active) : GameSession
    {
        $gameSession = new GameSession($dungeonState, $activeUserId, $status);
        $this->gameSessionRepository->save($gameSession);
        return $gameSession;
    }

    protected function fakeUser(string $username = "username", string $password = "password") : User
    {
        $user = new User($username);
        $user->setPassword($password);
        $this->userRepository->save($user);
        return $user;
    }

    protected function fakeHeroRecord(GameSession $gameSession, User $user, int $positionX = 0, int $positionY = 0, int $health = 5) : HeroRecord
    {
        $heroRecord = new HeroRecord($gameSession, $user, $positionX, $positionY, $health);
        $this->heroRepository->save($heroRecord);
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
}
