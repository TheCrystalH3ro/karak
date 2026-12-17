<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Persistence;

use App\Game\Domain\Inventory\Inventory;
use App\Game\Infrastructure\Serializer\InventorySerializer;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: "heroes")]
class PlayerRecord
{
    #[ORM\Id]
    #[ORM\GeneratedValue()]
    #[ORM\Column()]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: GameRecord::class, inversedBy: "players")]
    #[ORM\JoinColumn(name: 'game_session_id')]
    private GameRecord $game;

    #[ORM\Column()]
    private int $userId;

    #[ORM\Column()]
    private int $positionX;

    #[ORM\Column()]
    private int $positionY;

    #[ORM\Column()]
    private int $health;

    #[ORM\Column(type: 'json')]
    private array $inventoryState;

    #[ORM\Column()]
    private \DateTimeImmutable $createdAt;

    public function __construct(GameRecord $game, int $userId, int $positionX, int $positionY, int $health, ?array $inventoryState = null)
    {
        $this->game = $game;
        $this->userId = $userId;
        $this->positionX = $positionX;
        $this->positionY = $positionY;
        $this->health = $health;
        $this->inventoryState = $inventoryState ?? (new InventorySerializer())->serialize(Inventory::empty());
        $this->createdAt = new \DateTimeImmutable();

        $game->addPlayer($this);
    }

    public function update(int $positionX, int $positionY, int $health, array $inventoryState): void
    {
        $this->positionX = $positionX;
        $this->positionY = $positionY;
        $this->health = $health;
        $this->inventoryState = $inventoryState;
    }

    public function updateInventoryState(array $inventoryState): void
    {
        $this->inventoryState = $inventoryState;
    }

    public function id() : ?int
    {
        return $this->id;
    }

    public function game() : GameRecord
    {
        return $this->game;
    }

    public function userId() : int
    {
        return $this->userId;
    }

    public function positionX(): int
    {
        return $this->positionX;
    }

    public function positionY(): int
    {
        return $this->positionY;
    }

    public function health(): int
    {
        return $this->health;
    }

    public function inventoryState() : array
    {
        return $this->inventoryState;
    }

    public function createdAt() : \DateTimeImmutable
    {
        return $this->createdAt;
    }
}

