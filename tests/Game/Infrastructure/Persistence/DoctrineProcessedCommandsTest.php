<?php

declare(strict_types=1);

namespace App\Tests\Game\Infrastructure\Persistence;

use App\Game\Infrastructure\Persistence\DoctrineProcessedCommands;
use App\Tests\AbstractRepositoryTestCase;

final class DoctrineProcessedCommandsTest extends AbstractRepositoryTestCase
{
    public function testAddedCommandIsFoundAfterTheFlush(): void
    {
        $commands = new DoctrineProcessedCommands($this->em);

        self::assertFalse($commands->has('cmd-1'));

        $commands->add('cmd-1');
        $this->em->flush();
        $this->em->clear();

        self::assertTrue($commands->has('cmd-1'));
        self::assertFalse($commands->has('cmd-2'));
    }
}
