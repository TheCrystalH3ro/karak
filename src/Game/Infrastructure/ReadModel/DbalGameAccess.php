<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\ReadModel;

use App\Game\Application\Port\GameAccess;
use App\Game\Domain\GameId;
use App\Game\Domain\PlayerId;
use App\Game\Application\TurnView;
use App\Game\Domain\GameStatus;
use App\Game\Domain\Turn\TurnState;
use Doctrine\DBAL\Connection;
use Override;

final class DbalGameAccess implements GameAccess
{
    private const GAMES = 'game_sessions';
    private const PLAYERS = 'heroes';

    public function __construct(
        private readonly Connection $db
    ) {}

    #[Override]
    public function turnFor(GameId $game, PlayerId $player): ?TurnView
    {
        $row = $this->db->fetchAssociative(
            sprintf(
                'SELECT g.status, g.active_user_id, g.turn_state
                    FROM %s g
                    JOIN %s h ON h.game_session_id = g.id
                    WHERE g.id = :game AND h.user_id = :player',
                self::GAMES, self::PLAYERS
            ),
            ['game' => $game->value, 'player' => $player->value]
        );

        if ($row === false)
            return null;

        return new TurnView(
            GameStatus::from($row['status']),
            new PlayerId((int) $row['active_user_id']),
            TurnState::from($row['turn_state'])
        );
    }

    #[Override]
    public function isPlayer(GameId $game, PlayerId $player): bool
    {
        return (bool) $this->db->fetchOne(
            sprintf('SELECT 1 FROM %s WHERE game_session_id = :game AND user_id = :player', self::PLAYERS),
            ['game' => $game->value, 'player' => $player->value]
        );
    }
}
