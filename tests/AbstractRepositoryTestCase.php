<?php

declare(strict_types=1);

namespace App\Tests;

use App\Events\GameEvent;
use App\Game\Application\Command\ActionCommand;
use App\Game\Infrastructure\Outbox\OutboxRelay;
use App\Game\Infrastructure\Serializer\DungeonSerializer;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;

abstract class AbstractRepositoryTestCase extends KernelTestCase
{
    protected EntityManagerInterface $em;

    protected DungeonSerializer $serializer;

    #[Override]
    protected function setUp(): void
    {
        self::bootKernel();

        $this->em = self::getContainer()->get(\Doctrine\ORM\EntityManagerInterface::class);

        $this->serializer = self::getContainer()->get(DungeonSerializer::class);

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

    /** @return list<GameEvent> */
    protected function relayedEvents(): array
    {
        self::getContainer()->get(OutboxRelay::class)->publishPending(1000);

        return array_map(
            fn (Envelope $envelope) => $envelope->getMessage(),
            [...self::getContainer()->get('messenger.transport.realtime')->get()]
        );
    }

    protected function handle(ActionCommand $command): void
    {
        self::getContainer()->get(MessageBusInterface::class)->dispatch(new Envelope($command, [new ReceivedStamp('async')]));
    }
}
