<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Fake;

use App\Game\Application\Port\GameAccess;
use App\Game\Application\TurnView;
use App\Game\Domain\GameId;
use App\Game\Domain\PlayerId;
use Override;

final class InMemoryGameAccess implements GameAccess
{
    /** @var array<string, TurnView> */
    private array $turns = [];

    public function add(GameId $game, PlayerId $player, TurnView $turn): void
    {
        $this->turns[$this->key($game, $player)] = $turn;
    }

    #[Override]
    public function turnFor(GameId $game, PlayerId $player): ?TurnView
    {
        return $this->turns[$this->key($game, $player)] ?? null;
    }

    #[Override]
    public function isPlayer(GameId $game, PlayerId $player): bool
    {
        return isset($this->turns[$this->key($game, $player)]);
    }

    private function key(GameId $game, PlayerId $player): string
    {
        return $game->value . ':' . $player->value;
    }
}
