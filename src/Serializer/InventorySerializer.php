<?php

declare(strict_types=1);

namespace App\Serializer;

use App\Entity\Inventory;
use App\Entity\Item;
use App\Entity\Items\Key;
use App\Entity\Items\Scrolls\DamageScroll;
use App\Entity\Items\Scrolls\HealthScroll;
use App\Entity\Items\Treasure;
use App\Entity\Items\Weapon;
use App\Enums\ItemType;
use UnexpectedValueException;

readonly class InventorySerializer
{
    private const SCHEMA_VERSION = 1;

    private function createItem(array $serialized) : Item
    {
        $type = isset($serialized['type']) ? $serialized['type'] : throw new UnexpectedValueException("Missing value : type");

        switch ($type)
        {
            case "weapon":
                $bonus = isset($serialized['bonus']) ? $serialized['bonus'] : throw new UnexpectedValueException("Missing value : bonus");
                return new Weapon($bonus);
            case "scroll-damage":
                return new DamageScroll();
            case "scroll-health":
                return new HealthScroll();
            case "key":
                return new Key();
            case "treasure":
                $value = isset($serialized['value']) ? $serialized['value'] : throw new UnexpectedValueException("Missing value : value");
                return new Treasure($value);
        }

        throw new UnexpectedValueException("Unrecognized item type");
    }

    public function serialize(Inventory $inventory) : array
    {
        $json = [
            "schemaVersion" => self::SCHEMA_VERSION
        ];

        $sections = [];

        foreach(ItemType::cases() as $itemType)
        {
            $items = $inventory->getItems($itemType);
            $serialized = array_map(fn ($item): array => $item->serialize(), $items);

            $typeName = $itemType->toString();
            $sections[$typeName] = [];
            $sections[$typeName]["items"] = $serialized;
        }

        $json['sections'] = $sections;

        return $json;
    }

    public function deserialize(array $json) : Inventory
    {
        if (!isset($json['schemaVersion']))
            throw new UnexpectedValueException("Missing schemaVersion");

        $schemaVersion = (int) $json['schemaVersion'];

        if ($schemaVersion != 1)
            throw new UnexpectedValueException("Unrecognized schema version");

        if (!isset($json['sections']) || !is_array($json['sections']))
            throw new UnexpectedValueException("Missing value : sections");

        $serializedSections = $json['sections'];

        $sections = [];

        foreach(ItemType::cases() as $itemType)
        {
            $typeName = $itemType->toString();

            if (!isset($serializedSections[$typeName]) || !is_array($serializedSections[$typeName]))
                throw new UnexpectedValueException("Missing section : " . $typeName);

            if (!isset($serializedSections[$typeName]["items"]) || !is_array($serializedSections[$typeName]["items"]))
                throw new UnexpectedValueException("Missing section : " . $typeName . " items");

            $serializedItems = $serializedSections[$typeName]["items"];
            $items = array_map(fn (array $item) => $this->createItem($item), $serializedItems);

            $sections[$typeName] = $items;
        }

        return new Inventory(
            weapons: $sections[ItemType::Weapons->toString()],
            scrolls: $sections[ItemType::Scrolls->toString()],
            keys: $sections[ItemType::Keys->toString()],
            treasures: $sections[ItemType::Treasures->toString()]
        );
    }
}
