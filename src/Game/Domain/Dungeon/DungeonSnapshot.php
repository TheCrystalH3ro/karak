<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon;

readonly class DungeonSnapshot
{
    /**
     * @param array<string, Tile> $tiles
     * @param array<string, Token> $tokens
     */
    public function __construct(
        private array $tiles,
        private array $tokens
    )
    {}

    /**
     * @return array<string, Tile>
     */
    public function tiles() : array
    {
        return $this->tiles;
    }

    /**
     * @return array<string, Token>
     */
    public function tokens() : array
    {
        return $this->tokens;
    }
}
