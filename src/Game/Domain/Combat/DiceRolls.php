<?php

declare(strict_types=1);

namespace App\Game\Domain\Combat;

use InvalidArgumentException;

final readonly class DiceRolls
{
    /** @var list<DiceRoll> */
    private array $rolls;

    public function __construct(DiceRoll ...$rolls)
    {
        if ($rolls === [])
            throw new InvalidArgumentException('Hod musí obsahovať aspoň jednu kocku.');

        $this->rolls = array_values($rolls);
    }

    public function total(): int
    {
        return array_sum($this->values());
    }

    /** @return list<int> */
    public function values(): array
    {
        return array_map(fn (DiceRoll $roll) => $roll->value, $this->rolls);
    }
}
