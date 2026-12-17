<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Persistence;

use App\Game\Domain\GameStatus;
use App\Game\Domain\Turn\Turn;
use App\Game\Domain\Turn\TurnState;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'game_sessions')]
class GameRecord
{
    #[ORM\Id]
    #[ORM\GeneratedValue()]
    #[ORM\Column()]
    private ?int $id = null;

    #[ORM\Column(type: 'json')]
    private array $dungeonState;

    #[ORM\Column()]
    private int $activeUserId;

    #[ORM\Column()]
    private int $movesRemaining = Turn::MAX_MOVES;

    #[ORM\Column(enumType: TurnState::class)]
    private TurnState $turnState = TurnState::Normal;

    #[ORM\Column(nullable: true)]
    private ?int $retreatPositionX = null;

    #[ORM\Column(nullable: true)]
    private ?int $retreatPositionY = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $pendingItemState = null;

    #[ORM\Column(options: ['default' => 1])]
    private int $turnNumber = 1;

    #[ORM\Column(options: ['default' => 0])]
    private int $stateVersion = 0;

    /** @var Collection<int, PlayerRecord> */
    #[ORM\OneToMany(mappedBy: 'game', targetEntity: PlayerRecord::class, cascade: ['persist'])]
    private Collection $players;

    #[ORM\Column(enumType: GameStatus::class)]
    private GameStatus $status;

    #[ORM\Column()]
    private \DateTimeImmutable $createdAt;

    public function __construct(array $dungeonState, int $activeUserId, GameStatus $status)
    {
        $this->dungeonState = $dungeonState;
        $this->activeUserId = $activeUserId;
        $this->status = $status;
        $this->players = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function updateState(GameStatus $status, int $activeUserId, int $movesRemaining, TurnState $turnState, ?int $retreatX, ?int $retreatY, ?array $pendingItemState, int $turnNumber, int $stateVersion, array $dungeonState)
    {
        $this->status = $status;
        $this->activeUserId = $activeUserId;
        $this->movesRemaining = $movesRemaining;
        $this->turnState = $turnState;
        $this->retreatPositionX = $retreatX;
        $this->retreatPositionY = $retreatY;
        $this->pendingItemState = $pendingItemState;
        $this->turnNumber = $turnNumber;
        $this->stateVersion = $stateVersion;
        $this->dungeonState = $dungeonState;
    }

    public function addPlayer(PlayerRecord $player): void
    {
        $this->players->add($player);
    }

    public function hasPlayer(int $userId): bool
    {
        foreach ($this->players as $player)
        {
            if ($player->userId() === $userId)
            {
                return true;
            }
        }

        return false;
    }

    public function id() : ?int
    {
        return $this->id;
    }

    public function dungeonState() : array
    {
        return $this->dungeonState;
    }

    public function activeUserId() : int
    {
        return $this->activeUserId;
    }

    public function movesRemaining() : int
    {
        return $this->movesRemaining;
    }

    public function turnState() : TurnState
    {
        return $this->turnState;
    }

    public function retreatPositionX() : ?int
    {
        return $this->retreatPositionX;
    }

    public function retreatPositionY() : ?int
    {
        return $this->retreatPositionY;
    }

    public function pendingItemState() : ?array
    {
        return $this->pendingItemState;
    }

    public function turnNumber(): int
    {
        return $this->turnNumber;
    }

    public function stateVersion(): int
    {
        return $this->stateVersion;
    }

    public function gameStatus() : GameStatus
    {
        return $this->status;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return Collection<int, PlayerRecord> */
    public function players(): Collection
    {
        return $this->players;
    }
}
