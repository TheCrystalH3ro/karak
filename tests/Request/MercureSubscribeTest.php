<?php

declare(strict_types=1);

namespace App\Tests\Request;

use App\Tests\AbstractWebRequestTestCase;
use App\Tests\Support\GameFixtures;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\Token\Plain;

final class MercureSubscribeTest extends AbstractWebRequestTestCase
{
    use GameFixtures;

    public function testSubscribeTokenContainsCorrectTopic() : void
    {
        $session = $this->fakeGameSession();
        $user = $this->fakeUser();
        $this->fakeHeroRecord($session, $user);

        $this->authRequest($user, 'GET', '/api/' . $session->id() . '/subscribe');

        self::assertResponseIsSuccessful();

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $token =  $response['token'];

        $parser = new Parser(new JoseEncoder());
        $parsedToken = $parser->parse($token);

        self::assertInstanceOf(Plain::class, $parsedToken);

        $mercureClaim = $parsedToken->claims()->get('mercure');

        self::assertEquals(
            ["http://localhost/games/{$session->id()}", "http://localhost/games/{$session->id()}/users/{$user->id()}"],
            $mercureClaim['subscribe']
        );
    }
}
