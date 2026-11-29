<?php

declare(strict_types=1);

namespace App\Serializer;

use App\Common\Position;
use App\Entity\Tiles\RoomTile;
use App\Entity\Tiles\TunnelTile;
use App\Entity\Tokens\EmptyToken;
use App\Entity\Tokens\ItemToken;
use App\Entity\Tokens\MonsterToken;
use App\Entity\Tokens\TreasureToken;
use App\Enums\Direction;
use App\Records\DungeonRecord;
use UnexpectedValueException;

readonly class DungeonSerializer
{
    private const SCHEMA_VERSION = 1;

    public function __construct(
        private readonly ItemSerializer $itemSerializer = new ItemSerializer(),
    ) {
    }

    private function readPosition(array $json) : Position
    {
        $serializedPosition = isset($json['position']) ? $json['position'] : throw new UnexpectedValueException("Missing value : position");

        if (!isset($serializedPosition['x']) || !isset($serializedPosition['y']))
                throw new UnexpectedValueException("Invalid position format");

        return new Position($serializedPosition['x'], $serializedPosition['y']);
    }

    public function serialize(DungeonRecord $record) : array
    {
        $json = [
            "schemaVersion" => self::SCHEMA_VERSION
        ];

        $tiles = [];
        $tokens = [];

        foreach ($record->getTiles() as $posKey => $tile)
        {
            $position = Position::fromString($posKey);

            $serializedTile = $tile->serialize();
            $serializedTile['position'] = [
                "x" => $position->getX(),
                "y" => $position->getY()
            ];

            $tiles[] = $serializedTile;
        }

        foreach ($record->getTokens() as $posKey => $token)
        {
            $position = Position::fromString($posKey);

            $serializedToken = $token->serialize();
            $serializedToken['position'] = [
                "x" => $position->getX(),
                "y" => $position->getY()
            ];

            $tokens[] = $serializedToken;
        }

        $json["tiles"] = $tiles;
        $json["tokens"] = $tokens;

        return $json;
    }

    public function deserialize(array $json) : DungeonRecord
    {
        if (!isset($json['schemaVersion']))
            throw new UnexpectedValueException("Missing schemaVersion");

        $schemaVersion = (int) $json['schemaVersion'];

        if ($schemaVersion != 1)
            throw new UnexpectedValueException("Unrecognized schema version");

        if (!isset($json['tiles']) || !is_array($json['tiles']))
            throw new UnexpectedValueException("Missing value : tiles");

        $serializedTiles = $json['tiles'];

        if (!isset($json['tokens']) || !is_array($json['tokens']))
            throw new UnexpectedValueException("Missing value : tokens");

        $serializedTokens = $json['tokens'];

        $tiles = [];
        $tokens = [];

        foreach ($serializedTiles as $serializedTile)
        {
            $position = $this->readPosition($serializedTile);
            $type = isset($serializedTile['type']) ? $serializedTile['type'] : throw new UnexpectedValueException("Missing value : type");
            $serializedExits = (isset($serializedTile['exits']) && is_array($serializedTile['exits'])) ? $serializedTile['exits'] : throw new UnexpectedValueException("Missing value : exits");

            $exits = array_map(fn($exit) => Direction::fromString($exit), $serializedExits);

            $tile = null;

            switch ($type) {
                case "room":
                    $tile = new RoomTile($exits);
                    break;
                case "tunnel":
                    $tile = new TunnelTile($exits);
                    break;
                default:
                    throw new UnexpectedValueException("Unrecognized tile type");
            }

            $posKey = $position->__toString();

            $tiles[$posKey] = $tile;
        }

        foreach ($serializedTokens as $serializedToken)
        {
            $position = $this->readPosition($serializedToken);
            $type = isset($serializedToken['type']) ? $serializedToken['type'] : throw new UnexpectedValueException("Missing value : type");

            $token = null;

            switch ($type) {
                case "empty":
                    $token = new EmptyToken();
                    break;
                case "monster":
                    $strength = isset($serializedToken['strength']) ? $serializedToken['strength'] : throw new UnexpectedValueException("Missing value : strength");
                    $drop = isset($serializedToken['drop']) ? $this->itemSerializer->deserialize($serializedToken['drop']) : null;
                    $token = new MonsterToken($strength, $drop);

                    break;
                case "treasure":
                    $value = isset($serializedToken['value']) ? $serializedToken['value'] : throw new UnexpectedValueException("Missing value : value");
                    $token = new TreasureToken($value);
                    break;
                case "item":
                    $token = new ItemToken($this->itemSerializer->deserialize(
                        $serializedToken['item'] ?? throw new UnexpectedValueException("Missing value : item")
                    ));
                    break;
                default:
                    throw new UnexpectedValueException("Unrecognized token type");
            }

            $posKey = $position->__toString();

            $tokens[$posKey] = $token;
        }

        return new DungeonRecord($tiles, $tokens);
    }
}
