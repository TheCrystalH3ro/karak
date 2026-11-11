<?php

declare(strict_types=1);

namespace App\Entity\Models;

use App\Common\Position;
use App\Entity\Hero;
use App\Entity\Inventory;
use App\Repository\Doctrine\DoctrineHeroRepository;
use App\Serializer\InventorySerializer;
use App\Serializer\ItemSerializer;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DoctrineHeroRepository::class)]
#[ORM\Table(name: "heroes")]
class HeroRecord
{
    #[ORM\Id]
    #[ORM\GeneratedValue()]
    #[ORM\Column()]
    private ?int $id = null;

    #[ORM\ManyToOne(GameSession::class, inversedBy: "heroRecords")]
    #[ORM\JoinColumn(name: 'game_session_id')]
    private GameSession $gameSession;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: "user_id")]
    private User $user;

    #[ORM\Column()]
    private int $positionX;

    #[ORM\Column()]
    private int $positionY;

    #[ORM\Column()]
    private int $health;

    #[ORM\Column(type: 'json')]
    private array $inventoryState = [];

    #[ORM\Column()]
    private \DateTimeImmutable $createdAt;

    public function __construct(GameSession $gameSession, User $user, int $positionX, int $positionY, int $health)
    {
        $this->gameSession = $gameSession;
        $this->user = $user;
        $this->positionX = $positionX;
        $this->positionY = $positionY;
        $this->health = $health;
        $this->createdAt = new \DateTimeImmutable();

        $this->inventoryState = (new InventorySerializer(new ItemSerializer()))->serialize(new Inventory());

        $this->gameSession->addHeroRecord($this);
    }

    public function setId(int $id) : void
    {
        $this->id = $id;
    }

    public function getId() : ?int
    {
        return $this->id;
    }

    public function getCreatedAt() : \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getGameSession() : GameSession
    {
        return $this->gameSession;
    }

    public function getUser() : User
    {
        return $this->user;
    }

    public function getPosition(): Position
    {
        return new Position($this->positionX, $this->positionY);
    }

    public function getHealth(): int
    {
        return $this->health;
    }

    public function getInventoryState() : array
    {
        return $this->inventoryState;
    }

    public function updateInventoryState(array $state) : void
    {
        $this->inventoryState = $state;
    }

    public function toHero(Inventory $inventory) : Hero
    {
        return new Hero(new Position($this->positionX, $this->positionY), $this->health, $inventory);
    }

    public function updateFromHero(Hero $hero) : void
    {
        $this->positionX = $hero->getPosition()->getX();
        $this->positionY = $hero->getPosition()->getY();
        $this->health = $hero->getHealth();
    }
}
