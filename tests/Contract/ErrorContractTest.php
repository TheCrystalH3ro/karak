<?php

declare(strict_types=1);

namespace App\Tests\Contract;

final class ErrorContractTest extends ContractTestCase
{
    public function testUnknownRoute(): void
    {
        $this->authRequest($this->fakeUser('alice'), 'GET', '/api/this/does/not/exist');

        self::assertResponseStatusCodeSame(404);
        self::assertSame(['code' => 'not_found'], $this->error());
    }

    public function testWrongMethod(): void
    {
        $this->authRequest($this->fakeUser('alice'), 'GET', '/api/1/move');

        self::assertResponseStatusCodeSame(405);
        self::assertSame(['code' => 'method_not_allowed'], $this->error());
    }

    public function testMalformedJson(): void
    {
        [$session, [$alice]] = $this->game(1, $this->twoTileMap());

        $this->client->request(
            'POST', $this->path($session, 'move'), [], [],
            $this->authHeaders($alice) + ['CONTENT_TYPE' => 'application/json'], '{not json'
        );

        self::assertResponseStatusCodeSame(400);
        self::assertSame('bad_request', $this->json()['error']['code']);
    }
}
