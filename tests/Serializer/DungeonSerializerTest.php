<?php

declare(strict_types=1);

namespace App\Tests\Serializer;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\DungeonSnapshot;
use App\Game\Domain\Dungeon\Tiles\RoomTile;
use App\Game\Domain\Dungeon\Tiles\TunnelTile;
use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use App\Game\Infrastructure\Serializer\DungeonSerializer;
use PHPUnit\Framework\TestCase;

final class DungeonSerializerTest extends TestCase
{
    public function testSerialize()
    {
        $tiles = [
            "X0Y0" => new TunnelTile([
                Direction::North,
                Direction::East,
                Direction::South,
                Direction::West,
            ]),
            "X-1Y0" => new RoomTile([
                Direction::East,
                Direction::West
            ])
        ];

        $tokens = [
            "X-1Y-1" => new MonsterToken(5)
        ];

        $dungeonSnapshot = new DungeonSnapshot($tiles, $tokens);

        $dungeonSerializer = new DungeonSerializer();

        $json = $dungeonSerializer->serialize($dungeonSnapshot);

        self::assertArrayHasKey("schemaVersion", $json);
        self::assertArrayHasKey("tiles", $json);
        self::assertArrayHasKey("tokens", $json);

        self::assertIsArray($json['tiles']);
        self::assertIsArray($json['tokens']);

        self::assertEquals(2, count($json['tiles']));
        self::assertEquals(1, count($json['tokens']));

        self::assertArrayHasKey("position", $json['tiles'][0]);
        self::assertArrayHasKey("type", $json['tiles'][0]);
        self::assertArrayHasKey("exits", $json['tiles'][0]);

        self::assertArrayHasKey("x", $json['tiles'][0]['position']);
        self::assertArrayHasKey("y", $json['tiles'][0]['position']);

        self::assertEquals(0, $json['tiles'][0]['position']['x']);
        self::assertEquals(0, $json['tiles'][0]['position']['y']);

        self::assertEquals("tunnel", $json['tiles'][0]['type']);

        self::assertIsArray($json['tiles'][0]['exits']);
        self::assertEquals(4, count($json['tiles'][0]['exits']));

        self::assertEquals("North", $json['tiles'][0]['exits'][0]);
        self::assertEquals("East", $json['tiles'][0]['exits'][1]);
        self::assertEquals("South", $json['tiles'][0]['exits'][2]);
        self::assertEquals("West", $json['tiles'][0]['exits'][3]);

        self::assertEquals(-1, $json['tiles'][1]['position']['x']);

        self::assertEquals("room", $json['tiles'][1]['type']);

        self::assertEquals(-1, $json['tokens'][0]['position']['x']);
        self::assertEquals(-1, $json['tokens'][0]['position']['y']);

        self::assertEquals("monster", $json['tokens'][0]['type']);
        self::assertArrayHasKey("strength", $json['tokens'][0]);
        self::assertEquals(5, $json['tokens'][0]['strength']);
    }

    public function testDeserialize()
    {
        $rawJson = '
            {
                "schemaVersion": 1,
                "tiles": [
                    {
                        "position": {
                            "x": 0,
                            "y": 0
                        },
                        "type": "tunnel",
                        "exits": [
                            "North",
                            "East",
                            "South",
                            "West"
                        ]
                    },
                    {
                        "position": {
                            "x": -1,
                            "y": 0
                        },
                        "type": "room",
                        "exits": [
                            "East",
                            "West"
                        ]
                    }
                ],
                "tokens": [
                    {
                        "position": {
                            "x": -1,
                            "y": -1
                        },
                        "type": "monster",
                        "strength": 5,
                        "drop": null
                    }
                ]
            }
        ';

        $json = json_decode($rawJson, true);

        $dungeonSerializer = new DungeonSerializer();

        $snapshot = $dungeonSerializer->deserialize($json);

        $tiles = $snapshot->tiles();
        $tokens = $snapshot->tokens();

        self::assertEquals(2, count($tiles));
        self::assertEquals(1, count($tokens));

        $tileKeys = array_keys($tiles);
        $tokenKeys = array_keys($tokens);

        self::assertEquals("X0Y0", $tileKeys[0]);
        self::assertEquals("X-1Y0", $tileKeys[1]);

        self::assertEquals("X-1Y-1", $tokenKeys[0]);

        self::assertInstanceOf(TunnelTile::class, $tiles["X0Y0"]);
        self::assertInstanceOf(RoomTile::class, $tiles["X-1Y0"]);

        self::assertInstanceOf(MonsterToken::class, $tokens["X-1Y-1"]);

        self::assertTrue($tiles["X0Y0"]->hasOpening(Direction::North));
        self::assertTrue($tiles["X0Y0"]->hasOpening(Direction::East));
        self::assertTrue($tiles["X0Y0"]->hasOpening(Direction::South));
        self::assertTrue($tiles["X0Y0"]->hasOpening(Direction::West));

        self::assertFalse($tiles["X-1Y0"]->hasOpening(Direction::North));

        /** @var MonsterToken $monster */
        $monster = $tokens["X-1Y-1"];

        self::assertEquals(5, $monster->strength()->value);
    }

    public function testSaveAndLoad()
    {
        $tiles = [
            "X0Y0" => new TunnelTile([
                Direction::North,
                Direction::East,
                Direction::South,
                Direction::West,
            ]),
            "X-1Y0" => new RoomTile([
                Direction::East,
                Direction::West
            ])
        ];

        $tokens = [
            "X-1Y0" => new MonsterToken(5)
        ];

        $dungeonSnapshot = new DungeonSnapshot($tiles, $tokens);

        $dungeonSerializer = new DungeonSerializer();

        $json = $dungeonSerializer->serialize($dungeonSnapshot);

        $snapshot = $dungeonSerializer->deserialize($json);

        self::assertEquals($dungeonSnapshot, $snapshot);
    }
}
