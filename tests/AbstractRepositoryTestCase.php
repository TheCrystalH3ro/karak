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
use Override;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

abstract class AbstractRepositoryTestCase extends KernelTestCase
{
    private EntityManagerInterface $em;

    protected HeroRepositoryInterface $heroRepository;
    protected UserRepositoryInterface $userRepository;
    protected GameSessionRepositoryInterface $gameSessionRepository;

    protected function fakeGameSession() : GameSession
    {
        $gameSession = new GameSession([], 1, GameState::Active);
        $this->gameSessionRepository->save($gameSession);
        return $gameSession;
    }

    protected function fakeUser() : User
    {
        $user = new User("username", "username");
        $this->userRepository->save($user);
        return $user;
    }

    protected function fakeHeroRecord(GameSession $gameSession, User $user) : HeroRecord
    {
        $heroRecord = new HeroRecord($gameSession, $user, 2, 5, 3);
        $this->heroRepository->save($heroRecord);
        return $heroRecord;
    }

    #[Override]
    protected function setUp(): void
    {
        self::bootKernel();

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
