<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTCreatedEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: Events::JWT_CREATED)]
final class JwtPayloadListener
{
    public function __invoke(JWTCreatedEvent $event): void
    {
        $user = $event->getUser();

        if (!$user instanceof User)
            return;

        $event->setData([...$event->getData(), 'userId' => $user->id()]);
    }
}
