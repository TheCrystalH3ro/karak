<?php

declare(strict_types=1);

namespace App\Serializer;

use App\Entity\Item;
use App\Entity\Items\Key;
use App\Entity\Items\Scrolls\DamageScroll;
use App\Entity\Items\Scrolls\HealthScroll;
use App\Entity\Items\Treasure;
use App\Entity\Items\Weapon;
use UnexpectedValueException;

readonly class ItemSerializer
{
    public function serialize(Item $item) : array
    {
        return $item->serialize();
    }

    public function deserialize(array $serialized) : Item
    {
        $type = isset($serialized['type']) ? $serialized['type'] : throw new UnexpectedValueException("Missing value : type");

        return match ($type) {
            "weapon" => new Weapon($serialized['bonus']) ?? throw new UnexpectedValueException("Missing value : bonus"),
            "scroll-damage" => new DamageScroll(),
            "scroll-health" => new HealthScroll(),
            "key" => new Key(),
            "treasure" => new Treasure($serialized['value']) ?? throw new UnexpectedValueException("Missing value : value"),
            default => throw new UnexpectedValueException("Unrecognized item type"),
        };
    }
}
