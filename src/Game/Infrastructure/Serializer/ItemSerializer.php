<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Serializer;

use App\Game\Domain\Item\Item;
use App\Game\Domain\Item\Key;
use App\Game\Domain\Item\Scrolls\DamageScroll;
use App\Game\Domain\Item\Scrolls\HealthScroll;
use App\Game\Domain\Item\Treasure;
use App\Game\Domain\Item\Weapon;
use UnexpectedValueException;

readonly class ItemSerializer
{
    public function serialize(Item $item) : array
    {
        return $item->serialize();
    }

    public function deserialize(array $data) : Item
    {
        $type = $data['type'] ?? throw new UnexpectedValueException("Missing value : type");

        return match ($type) {
            "weapon" => new Weapon($data['bonus']) ?? throw new UnexpectedValueException("Missing value : bonus"),
            "scroll-damage" => new DamageScroll(),
            "scroll-health" => new HealthScroll(),
            "key" => new Key(),
            "treasure" => new Treasure($data['value']) ?? throw new UnexpectedValueException("Missing value : value"),
            default => throw new UnexpectedValueException("Unrecognized item type"),
        };
    }
}
