<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Entity\Models\User;
use Lexik\Bundle\JWTAuthenticationBundle\Encoder\JWTEncoderInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

final class AuthContractTest extends ContractTestCase
{
    private const PASSWORD = 'strongpass1';

    private function register(string $name = 'alice'): void
    {
        $this->client->jsonRequest('POST', '/api/register', ['username' => $name, 'password' => self::PASSWORD]);
    }

    private function withToken(string $token): void
    {
        $this->client->jsonRequest('GET', '/api/1/state', [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $token]);
    }

    public function testRegister(): void
    {
        $this->register();

        self::assertResponseStatusCodeSame(201);
        $this->snapshotResponse('register_201');
    }

    public function testDuplicateUsername(): void
    {
        $this->register();
        $this->register();

        self::assertResponseStatusCodeSame(409);
        $this->snapshotResponse('register_409_username_taken');
    }

    public function testRegisterValidation(): void
    {
        $this->client->jsonRequest('POST', '/api/register', []);
        self::assertResponseStatusCodeSame(422);
        $this->snapshotResponse('register_422_missing');

        $this->client->jsonRequest('POST', '/api/register', ['username' => 'ab', 'password' => 'short']);
        self::assertResponseStatusCodeSame(422);
        $this->snapshotResponse('register_422_too_short');
    }

    public function testLoginReturnsTokenWithUserIdClaim(): void
    {
        $this->register();
        $this->client->jsonRequest('POST', '/api/login', ['username' => 'alice', 'password' => self::PASSWORD]);

        self::assertResponseStatusCodeSame(200);

        $body = $this->json();
        self::assertSame(['token'], array_keys($body));

        $claims = self::getContainer()->get(JWTTokenManagerInterface::class)->parse($body['token']);
        self::assertSame($this->userRepository->findByUsername('alice')->getId(), $claims['userId']);
        self::assertSame('alice', $claims['username']);
        self::assertGreaterThan($claims['iat'], $claims['exp']);

        $this->snapshotResponse('login_200');
    }

    public function testLoginWithWrongPassword(): void
    {
        $this->register();
        $this->client->jsonRequest('POST', '/api/login', ['username' => 'alice', 'password' => 'wrong-password']);

        self::assertResponseStatusCodeSame(401);
        self::assertSame('invalid_credentials', $this->json()['error']['code']);
        $this->snapshotResponse('login_401_invalid_credentials');
    }

    public function testMissingToken(): void
    {
        $this->client->jsonRequest('GET', '/api/1/state');

        self::assertResponseStatusCodeSame(401);
        self::assertSame('unauthorized', $this->json()['error']['code']);
        $this->snapshotResponse('auth_401_missing_token');
    }

    public function testGarbageToken(): void
    {
        $this->withToken('this-is-not-a-jwt');

        self::assertResponseStatusCodeSame(401);
        self::assertSame('unauthorized', $this->json()['error']['code']);
    }

    public function testExpiredToken(): void
    {
        $this->fakeUser('alice');
        $token = self::getContainer()->get(JWTEncoderInterface::class)->encode([
            'username' => 'alice', 'iat' => time() - 7200, 'exp' => time() - 3600,
        ]);

        $this->withToken($token);

        self::assertResponseStatusCodeSame(401);
        self::assertSame('token_expired', $this->json()['error']['code']);
        $this->snapshotResponse('auth_401_token_expired');
    }

    public function testTokenOfNonExistentUser(): void
    {
        $this->withToken($this->createToken(new User('ghost')));

        self::assertResponseStatusCodeSame(401);
    }
}
