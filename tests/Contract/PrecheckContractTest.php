<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use PHPUnit\Framework\Attributes\DataProvider;

final class PrecheckContractTest extends ContractTestCase
{
    /** @return iterable<string, array{string, array, string, string}> endpoint, telo, scenár, očakávaný kód */
    public static function rejections(): iterable
    {
        $states = ['not_your_turn', 'awaiting_attack', 'awaiting_loot_choice', 'game_finished'];

        foreach ($states as $s)
            yield "move/$s" => ['move', ['direction' => 'West'], $s, $s];

        yield 'attack/normal' => ['attack', [], 'normal', 'not_awaiting_attack'];
        foreach (['not_your_turn', 'awaiting_loot_choice', 'game_finished'] as $s)
            yield "attack/$s" => ['attack', [], $s, $s];

        yield 'loot/normal' => ['loot', ['keepNew' => false], 'normal', 'not_awaiting_loot_choice'];
        foreach (['not_your_turn', 'awaiting_attack', 'game_finished'] as $s)
            yield "loot/$s" => ['loot', ['keepNew' => false], $s, $s];

        foreach (['pickup', 'open-chest'] as $endpoint)
            foreach ($states as $s)
                yield "$endpoint/$s" => [$endpoint, [], $s, $s];
    }

    /** @return iterable<string, array{string, string, array}> */
    public static function endpoints(): iterable
    {
        yield 'state' => ['GET', 'state', []];
        yield 'subscribe' => ['GET', 'subscribe', []];
        yield 'move' => ['POST', 'move', ['direction' => 'West']];
        yield 'attack' => ['POST', 'attack', []];
        yield 'loot' => ['POST', 'loot', ['keepNew' => false]];
        yield 'pickup' => ['POST', 'pickup', []];
        yield 'open-chest' => ['POST', 'open-chest', []];
    }

    #[DataProvider('rejections')]
    public function testActionIsRejectedImmediately(string $endpoint, array $body, string $scenario, string $expectedCode): void
    {
        [$session, $actor] = $this->scenario($scenario);

        $this->authRequest($actor, 'POST', $this->path($session, $endpoint), $body);

        self::assertResponseStatusCodeSame(409);
        self::assertSame(['code' => $expectedCode], $this->error());
        self::assertCount(0, $this->queuedCommands());
    }

    #[DataProvider('endpoints')]
    public function testEndpointRequiresAuthentication(string $method, string $endpoint, array $body): void
    {
        [$session] = $this->game(1, $this->twoTileMap());

        $this->client->jsonRequest($method, $this->path($session, $endpoint), $body);

        self::assertResponseStatusCodeSame(401);
        self::assertSame('unauthorized', $this->json()['error']['code']);
    }

    #[DataProvider('endpoints')]
    public function testEndpointRequiresMembership(string $method, string $endpoint, array $body): void
    {
        [$session] = $this->game(1, $this->twoTileMap());
        $stranger = $this->fakeUser('stranger');

        $this->authRequest($stranger, $method, $this->path($session, $endpoint), $body);

        self::assertResponseStatusCodeSame(404);
        self::assertSame(['code' => 'not_in_session'], $this->error());
        self::assertCount(0, $this->queuedCommands());
    }
}
