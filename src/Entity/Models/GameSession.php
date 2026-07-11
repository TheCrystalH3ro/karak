<?php

declare(strict_types=1);

namespace App\Entity\Models;

use App\Enums\GameState;
use App\Repository\Doctrine\DoctrineGameSessionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DoctrineGameSessionRepository::class)]
#[ORM\Table(name: 'game_sessions')]
class GameSession
{
    #[ORM\Id]
    #[ORM\GeneratedValue()]
    #[ORM\Column()]
    private ?int $id = null;

    #[ORM\Column(type: 'json')]
    private array $dungeonState;

    #[ORM\Column()]
    private int $activeUserId;

    #[ORM\OneToMany(mappedBy: 'gameSession', targetEntity: HeroRecord::class)]
    private Collection $heroRecords;

    #[ORM\Column(enumType: GameState::class)]
    private GameState $status;

    #[ORM\Column()]
    private \DateTimeImmutable $createdAt;

    public function __construct(array $dungeonState, int $activeUserId, GameState $status)
    {
        $this->dungeonState = $dungeonState;
        $this->activeUserId = $activeUserId;
        $this->status = $status;
        $this->heroRecords = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId() : ?int
    {
        return $this->id;
    }

    public function getDungeonState() : array
    {
        return $this->dungeonState;
    }

    public function updateDungeonState(array $dungeonState) : void
    {
        $this->dungeonState = $dungeonState;
    }

    public function getActiveUserId() : int
    {
        return $this->activeUserId;
    }

    public function advanceTurn(int $nextUserId) : void
    {
        $this->activeUserId = $nextUserId;
    }

    public function getHeroRecords() : Collection
    {
        return $this->heroRecords;
    }

    public function getGameStatus() : GameState
    {
        return $this->status;
    }

    public function finish() : void
    {
        $this->status = GameState::Finished;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
