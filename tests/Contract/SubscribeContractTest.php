<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\Token\Plain;

final class SubscribeContractTest extends ContractTestCase
{
    private function mercureSubscribeClaim(string $token): array
    {
        $parsed = (new Parser(new JoseEncoder()))->parse($token);
        self::assertInstanceOf(Plain::class, $parsed);

        return $parsed->claims()->get('mercure')['subscribe'];
    }

    public function testSubscribeContract(): void
    {
        [$session, [$alice, $bob]] = $this->game(2, $this->twoTileMap());

        $this->authRequest($alice, 'GET', $this->path($session, 'subscribe'));
        self::assertResponseStatusCodeSame(200);

        $body = $this->json();
        $keys = array_keys($body);
        sort($keys);
        self::assertSame(['hubUrl', 'status', 'token', 'topics'], $keys);

        self::assertCount(2, $body['topics']);
        self::assertStringEndsWith('/' . $session->getId(), $body['topics'][0]);
        self::assertStringEndsWith("/{$session->getId()}/users/{$alice->getId()}", $body['topics'][1]);
        self::assertSame($body['topics'], $this->mercureSubscribeClaim($body['token']));
        $this->snapshotResponse('subscribe_200');

        // Bob dostane vlastný user topic a nie Alicin.
        $this->authRequest($bob, 'GET', $this->path($session, 'subscribe'));
        $bobTopics = $this->json()['topics'];
        self::assertStringEndsWith("/users/{$bob->getId()}", $bobTopics[1]);
        self::assertNotContains($body['topics'][1], $bobTopics);
    }
}
