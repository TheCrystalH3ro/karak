<?php

declare(strict_types=1);

namespace App\Tests;

use App\Game\Application\Port\ProcessedCommands;
use App\Identity\User;
use App\Identity\UserRepository;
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

    protected UserRepository $userRepository;
    protected ProcessedCommands $processed;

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

        $this->userRepository = self::getContainer()->get(UserRepository::class);
        $this->processed = self::getContainer()->get(ProcessedCommands::class);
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
