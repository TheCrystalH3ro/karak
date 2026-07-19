<?php

declare(strict_types=1);

namespace App\Entity\Models;

use App\Common\Position;
use App\Enums\GameState;
use App\Repository\Doctrine\DoctrineGameSessionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DoctrineGameSessionRepository::class)]
#[ORM\Table(name: 'game_sessions')]
class GameSession
{
    private const MAX_MOVES_PER_TURN = 4;

    #[ORM\Id]
    #[ORM\GeneratedValue()]
    #[ORM\Column()]
    private ?int $id = null;

    #[ORM\Column(type: 'json')]
    private array $dungeonState;

    #[ORM\Column()]
    private int $activeUserId;

    #[ORM\Column()]
    private int $movesRemaining;

    #[ORM\Column()]
    private bool $inCombat;

    #[ORM\Column(nullable: true)]
    private ?int $retreatPositionX = null;

    #[ORM\Column(nullable: true)]
    private ?int $retreatPositionY = null;

    #[ORM\OneToMany(mappedBy: 'gameSession', targetEntity: HeroRecord::class, cascade: ['persist'])]
    private Collection $heroRecords;

    #[ORM\Column(enumType: GameState::class)]
    private GameState $status;

    #[ORM\Column()]
    private \DateTimeImmutable $createdAt;

    public function __construct(array $dungeonState, int $activeUserId, GameState $status)
    {
        $this->dungeonState = $dungeonState;
        $this->activeUserId = $activeUserId;
        $this->movesRemaining = self::MAX_MOVES_PER_TURN;
        $this->inCombat = false;
        $this->status = $status;
        $this->heroRecords = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function setId(int $id) : void
    {
        $this->id = $id;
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

    public function getMovesRemaining() : int
    {
        return $this->movesRemaining;
    }

    public function nextUserId(int $userId) : int
    {
        $userIds = array_map(fn (HeroRecord $h) => $h->getUser()->getId(), $this->heroRecords->toArray());
        sort($userIds);

        $currentIndex = array_search($userId, $userIds);

        if ($currentIndex === false)
            return $userIds[0];

        return $userIds[($currentIndex + 1) % count($userIds)];
    }

    public function consumeMove() : void
    {
        $this->movesRemaining--;

        if ($this->movesRemaining <= 0 && !$this->inCombat)
            $this->advanceTurn();
    }

    public function enterCombat(Position $retreatPosition) : void
    {
        $this->inCombat = true;
        $this->retreatPositionX = $retreatPosition->getX();
        $this->retreatPositionY = $retreatPosition->getY();
    }

    public function exitCombat() : void
    {
        $this->inCombat = false;
        $this->retreatPositionX = null;
        $this->retreatPositionY = null;
    }

    public function isInCombat() : bool
    {
        return $this->inCombat;
    }

    public function getRetreatPosition() : ?Position
    {
        if ($this->retreatPositionX === null || $this->retreatPositionY === null)
            return null;

        return new Position($this->retreatPositionX, $this->retreatPositionY);
    }

    public function endTurnNow() : void
    {
        $this->advanceTurn();
    }

    private function advanceTurn() : void
    {
        if ($this->inCombat)
            $this->exitCombat();

        $this->activeUserId = $this->nextUserId($this->activeUserId);
        $this->movesRemaining = self::MAX_MOVES_PER_TURN;
    }

    public function addHeroRecord(HeroRecord $heroRecord): void
    {
        $this->heroRecords->add($heroRecord);
    }

    /**
     * @return Collection<HeroRecord>
     */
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
