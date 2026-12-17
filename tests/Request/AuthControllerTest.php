<?php

declare(strict_types=1);

namespace App\Tests\Request;

use App\Identity\User;
use App\Tests\AbstractWebRequestTestCase;
use App\Tests\Support\GameFixtures;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Override;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AuthControllerTest extends AbstractWebRequestTestCase
{
    use GameFixtures;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
    }

    public function testFindByUsername() : void
    {
        $user = new User("MyUser");
        $user->setPassword("password");

        $this->userRepository->save($user);

        $found = $this->userRepository->findByUsername($user->username());

        self::assertNotNull($found);
        self::assertEquals($user->id(), $found->id());
    }

    public function testRegister() : void
    {
        $username = "Steve";
        $password = "strongpassword";

        $this->client->jsonRequest('POST', '/api/register', ['username' => $username, 'password' => $password]);

        self::assertResponseStatusCodeSame(201);

        $user = $this->userRepository->findByUsername($username);

        self::assertNotNull($user);
        self::assertEquals($username, $user->username());
        self::assertNotEquals($password, $user->getPassword());

        $passwordHasher = self::getContainer()->get(UserPasswordHasherInterface::class);

        self::assertTrue($passwordHasher->isPasswordValid($user, $password));
    }

    public function testDuplicitUsernameFails() : void
    {
        $username = "User";
        $password = "strongpassword";

        $this->client->jsonRequest('POST', '/api/register', ['username' => $username, 'password' => $password]);

        self::assertResponseStatusCodeSame(201);

        $this->client->jsonRequest('POST', '/api/register', ['username' => $username, 'password' => $password]);

        self::assertResponseStatusCodeSame(409);
    }

    public function testMissingFieldsReturnsValidationError(): void
    {
        $this->client->jsonRequest('POST', '/api/register', []);

        self::assertResponseStatusCodeSame(422);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        self::assertArrayHasKey('error', $response);
        self::assertArrayHasKey('fields', $response['error']);
        self::assertArrayHasKey("username", $response['error']['fields']);
        self::assertArrayHasKey("password", $response['error']['fields']);
    }

    public function testShorterThanMinReturnsValidationError() : void
    {
        $username = "Us";
        $password = "pass";

        $this->client->jsonRequest('POST', '/api/register', ['username' => $username, 'password' => $password]);

        self::assertResponseStatusCodeSame(422);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        self::assertArrayHasKey('error', $response);
        self::assertArrayHasKey('fields', $response['error']);
        self::assertArrayHasKey("username", $response['error']['fields']);
        self::assertArrayHasKey("password", $response['error']['fields']);
    }

    public function testLogin() : void
    {
        $username = "User";
        $password = "strongpassword";

        $this->client->jsonRequest('POST', '/api/register', ['username' => $username, 'password' => $password]);

        $this->client->jsonRequest('POST', '/api/login', ['username' => $username, 'password' => $password]);

        self::assertResponseStatusCodeSame(200);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        self::assertArrayHasKey("token", $response);
    }

    public function testFailedLogin() : void
    {
        $username = "User";
        $password = "strongpassword";
        $wrongPassword = "weakpassword";

        $this->client->jsonRequest('POST', '/api/register', ['username' => $username, 'password' => $password]);

        $this->client->jsonRequest('POST', '/api/login', ['username' => $username, 'password' => $wrongPassword]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testProtectedRouteBlockedForGuests() : void
    {
        $session = $this->fakeGameSession();

        $this->client->jsonRequest('POST', '/api/'. $session->id() .'/move', ['direction' => 'North']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testProtectedRouteAllowedWhenAuthenticated() : void
    {
        $session = $this->fakeGameSession();
        $user = $this->fakeUser();
        $this->fakeHeroRecord($session, $user);

        $this->authRequest($user, 'POST', '/api/'. $session->id() .'/move', ['direction' => 'North']);

        self::assertResponseStatusCodeSame(202);
    }

    public function testTokenCreatedForCorrectUser()
    {
        $user = new User("MyUser");
        $password = "strongpassword";

        $passwordHasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($passwordHasher->hashPassword($user, $password));

        $this->userRepository->save($user);

        $this->client->jsonRequest('POST', '/api/login', ['username' => $user->username(), 'password' => $password]);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $token = $response['token'];

        $jwtManager = self::getContainer()->get(JWTTokenManagerInterface::class);
        $payload = $jwtManager->parse($token);

        self::assertEquals($user->username(), $payload['username']);
    }

    public function testTokenForNonExistentUserFails()
    {
        $user = new User("FakeUser");

        $session = $this->fakeGameSession();

        $this->authRequest($user, 'POST', '/api/'. $session->id() .'/move', ['direction' => 'North']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testInvalidToken(): void
    {
        $session = $this->fakeGameSession();

        $this->client->jsonRequest(
            'POST',
            '/api/' . $session->id() . '/move',
            ['direction' => 'North'],
            ['HTTP_AUTHORIZATION' => 'Bearer this-is-not-a-valid-jwt']
        );

        self::assertResponseStatusCodeSame(401);
    }
}
