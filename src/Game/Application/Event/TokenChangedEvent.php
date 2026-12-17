<?php

declare(strict_types=1);

namespace App\Game\Application\Event;

use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Dungeon\Token;
use Override;

final class TokenChangedEvent extends GameEvent
{
    public function __construct(int $sessionId, string $commandId, public readonly Position $position, public readonly ?Token $token = null)
    {
        return parent::__construct($sessionId, $commandId);
    }

    #[Override]
    public function eventType(): string
    {
        return "TokenChanged";
    }

    #[Override]
    protected function payload(): array
    {
        return [
            'position' => $this->position->toArray(),
            'token' => $this->token?->toPublicArray()
        ];
    }
}
