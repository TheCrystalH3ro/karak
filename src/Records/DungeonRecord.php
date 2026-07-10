<?php

declare(strict_types=1);

namespace App\Records;

use App\Entity\DungeonTile;
use App\Entity\Token;

readonly class DungeonRecord
{
    /**
     * @param array<string, DungeonTile> $tiles
     * @param array<string, Token> $tokens
     */
    public function __construct(
        private array $tiles,
        private array $tokens
    )
    {}

    /**
     * @return array<string, DungeonTile>
     */
    public function getTiles() : array
    {
        return $this->tiles;
    }

    /**
     * @return array<string, Token>
     */
    public function getTokens() : array
    {
        return $this->tokens;
    }
}
