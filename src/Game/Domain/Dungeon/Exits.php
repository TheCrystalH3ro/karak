<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon;

use InvalidArgumentException;

final readonly class Exits
{
    /** @var list<Direction> */
    private array $directions;

    public function __construct(Direction ...$directions)
    {
        $unique = array_values(array_unique($directions, SORT_REGULAR));

        if ($unique === [])
            throw new InvalidArgumentException('Dlaždica musí mať aspoň jeden východ.');

        $this->directions = $unique;
    }

    public function has(Direction $direction): bool
    {
        return in_array($direction, $this->directions, true);
    }

    /** @return list<Direction> */
    public function all(): array
    {
        return $this->directions;
    }
}
