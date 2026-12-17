<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\ReadModel;

use App\Game\Application\Query\GameStateReader;
use App\Game\Application\Query\GameStateView;
use App\Game\Application\Query\GetGameState;
use App\Game\Application\View\InventoryView;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Hero\Health;
use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\PlayerId;
use App\Game\Domain\Turn\TurnState;
use App\Game\Infrastructure\Serializer\DungeonSerializer;
use App\Game\Infrastructure\Serializer\InventorySerializer;
use Doctrine\DBAL\Connection;
use Override;

final class DbalGameStateReader implements GameStateReader
{
    private const SQL = <<<'SQL'
        SELECT g.status, g.active_user_id, g.moves_remaining, g.turn_state, g.turn_number, g.state_version,
                g.dungeon_state, g.pending_item_state,
                h.user_id, u.username, h.position_x, h.position_y, h.health, h.inventory_state
        FROM game_sessions g
        JOIN heroes h ON h.game_session_id = g.id
        LEFT JOIN users u ON u.id = h.user_id
        WHERE g.id = :game
        ORDER BY h.user_id
    SQL;

    public function __construct(
        private readonly Connection $db,
        private readonly DungeonSerializer $dungeons,
        private readonly InventorySerializer $inventories,
    ) {}

    #[Override]
    public function read(GetGameState $query): ?GameStateView
    {
        $rows = $this->db->fetchAllAssociative(self::SQL, ['game' => $query->game->value]);

        if (!$this->isPlayer($rows, $query->viewer))
            return null;

        $game = $rows[0];
        $turnState = (string) $game['turn_state'];

        $players = [];

        foreach ($rows as $row)
        {
            $players[] = [
                'userId' => (int) $row['user_id'],
                'username' => (string) ($row['username'] ?? ''),
                'position' => ['x' => (int) $row['position_x'], 'y' => (int) $row['position_y']],
                'health' => (int) $row['health'],
                'maxHealth' => Health::MAX
            ] + InventoryView::of($this->inventories->deserialize($this->json($row['inventory_state']) ?? []));
        }

        return new GameStateView(
            sessionId: $query->game->value,
            localUserId: $query->viewer->value,
            version: (int) $game['state_version'],
            status: (string) $game['status'],
            activeUserId: (int) $game['active_user_id'],
            turnOrder: array_column($players, 'userId'),
            turnState: $turnState,
            movesRemaining: (int) $game['moves_remaining'],
            turnNumber: (int) $game['turn_number'],
            inventoryCapacity: Inventory::capacities(),
            pendingItem: $turnState === TurnState::AwaitingLootChoice->value ? $this->json($game['pending_item_state']) : null,
            players: $players,
            tiles: $this->tiles($this->json($game['dungeon_state']) ?? [])
        );
    }

    /** @param list<array<string, mixed>> $rows */
    private function isPlayer(array $rows, PlayerId $viewer): bool
    {
        foreach ($rows as $row)
        {
            if ((int) $row['user_id'] === $viewer->value)
            {
                return true;
            }
        }

        return false;
    }

    /** @return list<array<string, mixed>> */
    private function tiles(array $dungeonState): array
    {
        $dungeon = $this->dungeons->deserialize($dungeonState);
        $tokens = $dungeon->tokens();
        $tiles = [];

        foreach ($dungeon->tiles() as $key => $tile)
        {
            $tiles[] = [
                'position' => Position::fromString((string) $key)->toArray(),
                'tile' => $tile->serialize(),
                'token' => isset($tokens[$key]) ? $tokens[$key]->toPublicArray() : null
            ];
        }

        return $tiles;
    }

    private function json(string|array|null $value) : ?array
    {
        if ($value === null)
            return null;

        return is_array($value) ? $value : json_decode($value, true, flags: JSON_THROW_ON_ERROR);
    }
}
