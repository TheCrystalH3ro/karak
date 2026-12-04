<?php

declare(strict_types=1);

namespace App\Tests\Request;

use App\Tests\AbstractWebRequestTestCase;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\Token\Plain;

final class MercureSubscribeTest extends AbstractWebRequestTestCase
{
    public function testSubscribeTokenContainsCorrectTopic() : void
    {
        $session = $this->fakeGameSession();
        $user = $this->fakeUser();
        $this->fakeHeroRecord($session, $user);

        $this->authRequest($user, 'GET', '/api/' . $session->getId() . '/subscribe');

        self::assertResponseIsSuccessful();

        $response = json_decode($this->client->getResponse()->getContent(), true);
        $token =  $response['token'];

        $parser = new Parser(new JoseEncoder());
        $parsedToken = $parser->parse($token);

        self::assertInstanceOf(Plain::class, $parsedToken);

        $mercureClaim = $parsedToken->claims()->get('mercure');

        self::assertEquals(
            ["http://localhost/games/{$session->getId()}", "http://localhost/games/{$session->getId()}/users/{$user->getId()}"],
            $mercureClaim['subscribe']
        );
    }
}
