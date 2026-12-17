<?php

declare(strict_types=1);

namespace App\Tests\Serializer;

use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\Item\ItemType;
use App\Game\Domain\Item\Key;
use App\Game\Domain\Item\Scrolls\DamageScroll;
use App\Game\Domain\Item\Scrolls\HealthScroll;
use App\Game\Domain\Item\Treasure;
use App\Game\Domain\Item\Weapon;
use App\Game\Infrastructure\Serializer\InventorySerializer;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class InventorySerializerTest extends TestCase
{
    public function testSerializeEmpty() : void
    {
        $serializer = new InventorySerializer();

        $inventory = new Inventory();

        $serialized = $serializer->serialize($inventory);

        self::assertNotEmpty($serialized);
        self::assertArrayHasKey("sections", $serialized);
        self::assertIsArray($serialized["sections"]);

        foreach (ItemType::cases() as $type)
        {
            $typeName = $type->toString();

            self::assertArrayHasKey($typeName, $serialized["sections"]);
            self::assertIsArray($serialized["sections"][$typeName]);
            self::assertArrayHasKey("items", $serialized["sections"][$typeName]);
            self::assertIsArray($serialized["sections"][$typeName]["items"]);
            self::assertCount(0, $serialized["sections"][$typeName]["items"]);
        }
    }

    public function testSerializeContainsNoCapacity() : void
    {
        $serializer = new InventorySerializer();

        $inventory = new Inventory();

        $inventory = $inventory->with(new Weapon(1));

        $serialized = $serializer->serialize($inventory);

        self::assertIsArray($serialized["sections"]["weapons"]);
        self::assertArrayNotHasKey("capacity", $serialized["sections"]["weapons"]);
        self::assertArrayHasKey("items", $serialized["sections"]["weapons"]);
    }

    public function testDeserializeWithMultipleItemsInSection() : void
    {
        $json = json_decode('
            {
                "schemaVersion" : "1",
                "sections" : {
                    "weapons" : {
                        "items" : []
                    },
                    "scrolls" : {
                        "items" : [
                            {
                                "type": "scroll-damage"
                            },
                            {
                                "type": "scroll-health"
                            }
                        ]
                    },
                    "keys" : {
                        "items" : []
                    },
                    "treasures" : {
                        "items" : []
                    }
                }
            }
        ', true);

        $serializer = new InventorySerializer();

        $inventory = $serializer->deserialize($json);

        $scrolls = $inventory->items(ItemType::Scrolls);

        self::assertCount(2, $scrolls);
        self::assertInstanceOf(DamageScroll::class, $scrolls[0]);
        self::assertInstanceOf(HealthScroll::class, $scrolls[1]);
    }

    public function testSaveAndLoad() : void
    {
        $serializer = new InventorySerializer();

        $inventory = new Inventory();

        $inventory = $inventory
            ->with(new Weapon(2))
            ->with(new Weapon(1))
            ->with(new HealthScroll())
            ->with(new DamageScroll())
            ->with(new Key())
            ->with(new Treasure(2))
            ->with(new Treasure(4))
            ->with(new Treasure(5))
            ->with(new Treasure(4));

        $serialized = $serializer->serialize($inventory);
        $deserialized = $serializer->deserialize($serialized);

        self::assertEquals($inventory, $deserialized);
    }

    public function testMissingSection() : void
    {
        $json = json_decode('
            {
                "schemaVersion" : "1",
                "sections" : {
                    "weapons" : {
                        "items" : []
                    },
                    "keys" : {
                        "items" : []
                    },
                    "treasures" : {
                        "items" : []
                    }
                }
            }
        ', true);

        $serializer = new InventorySerializer();

        $this->expectException(UnexpectedValueException::class);

        try {
            $serializer->deserialize($json);
        } catch(UnexpectedValueException $e)
        {
            self::assertEquals("Missing section : scrolls", $e->getMessage());
            throw $e;
        }
    }

    public function testUndefinedItemType() : void
    {
        $json = json_decode('
            {
                "schemaVersion" : "1",
                "sections" : {
                    "weapons" : {
                        "items" : [
                            {
                                "type": "waepon"
                            }
                        ]
                    },
                    "scrolls" : {
                        "items" : []
                    },
                    "keys" : {
                        "items" : []
                    },
                    "treasures" : {
                        "items" : []
                    }
                }
            }
        ', true);

        $serializer = new InventorySerializer();

        $this->expectException(UnexpectedValueException::class);

        try {
            $serializer->deserialize($json);
        } catch(UnexpectedValueException $e)
        {
            self::assertEquals("Unrecognized item type", $e->getMessage());
            throw $e;
        }
    }
}
