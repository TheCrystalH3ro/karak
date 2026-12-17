<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Serializer;

use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\Item\ItemType;
use UnexpectedValueException;

readonly class InventorySerializer
{
    private const SCHEMA_VERSION = 1;

    public function __construct(
        private readonly ItemSerializer $itemSerializer = new ItemSerializer()
    ) {
    }

    public function serialize(Inventory $inventory) : array
    {
        $json = [
            "schemaVersion" => self::SCHEMA_VERSION
        ];

        $sections = [];

        foreach(ItemType::cases() as $itemType)
        {
            $items = $inventory->items($itemType);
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
            $items = array_map(fn (array $item) => $this->itemSerializer->deserialize($item), $serializedItems);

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
