<?php

declare(strict_types=1);

namespace App\Tests\Game\Application;

use App\Game\Application\CommandId;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CommandIdTest extends TestCase
{
    private const UUID = '3f6c1c0e-5b7a-4f1e-9c52-2a8f6d7b1e10';

    public function testGeneratedIdIsValidAndUnique(): void
    {
        $a = CommandId::generate();
        $b = CommandId::generate();

        self::assertSame($a->toString(), CommandId::fromString($a->toString())->toString());
        self::assertFalse($a->equals($b));
    }

    public function testUppercaseIsNormalized(): void
    {
        $id = CommandId::fromString(strtoupper(self::UUID));

        self::assertSame(self::UUID, $id->toString());
        self::assertTrue($id->equals(CommandId::fromString(self::UUID)));
    }

    public function testNonUuidIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        CommandId::fromString('nie-uuid');
    }

    public function testEmptyStringIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        CommandId::fromString('');
    }
}
