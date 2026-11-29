<?php

declare(strict_types=1);

namespace App\Entity\Models;

use App\Common\Position;
use App\Entity\Item;
use App\Enums\GameState;
use App\Enums\TurnState;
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

    #[ORM\Column(options: ['default' => 0])]
    private int $stateVersion = 0;

    #[ORM\Column(options: ['default' => 1])]
    private int $turnNumber = 1;

    #[ORM\Column()]
    private int $activeUserId;

    #[ORM\Column()]
    private int $movesRemaining;

    #[ORM\Column(enumType: TurnState::class)]
    private TurnState $turnState = TurnState::Normal;

    #[ORM\Column(nullable: true)]
    private ?int $retreatPositionX = null;

    #[ORM\Column(nullable: true)]
    private ?int $retreatPositionY = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $pendingItemState = null;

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

    public function getStateVersion(): int
    {
        return $this->stateVersion;
    }

    public function nextVersion(): int
    {
        return ++$this->stateVersion;
    }

    public function getTurnNumber(): int
    {
        return $this->turnNumber;
    }

    public function getActiveUserId() : int
    {
        return $this->activeUserId;
    }

    public function getMovesRemaining() : int
    {
        return $this->movesRemaining;
    }

    /** @return list<int> */
    public function getTurnOrder(): array
    {
        $ids = array_map(fn (HeroRecord $h) => $h->getUser()->getId(), $this->heroRecords->toArray());
        sort ($ids);

        return $ids;
    }

    public function nextUserId(int $userId) : int
    {
        $order = $this->getTurnOrder();
        $currentIndex = array_search($userId, $order, true);

        if ($currentIndex === false)
            return $order[0];

        return $order[($currentIndex + 1) % count($order)];
    }

    public function consumeMove() : void
    {
        $this->movesRemaining--;

        if ($this->movesRemaining <= 0 && $this->turnState === TurnState::Normal)
            $this->advanceTurn();
    }

    public function enterCombat(Position $retreatPosition) : void
    {
        $this->turnState = TurnState::AwaitingAttack;
        $this->retreatPositionX = $retreatPosition->getX();
        $this->retreatPositionY = $retreatPosition->getY();
    }

    public function enterLootChoice(Item $item) : void
    {
        $this->turnState = TurnState::AwaitingLootChoice;
        $this->retreatPositionX = null;
        $this->retreatPositionY = null;
        $this->pendingItemState = $item->serialize();
    }

    public function getPendingItemState() : ?array
    {
        return $this->pendingItemState;
    }

    public function getTurnState() : TurnState
    {
        return $this->turnState;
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
        $this->turnState = TurnState::Normal;

        $this->retreatPositionX = null;
        $this->retreatPositionY = null;

        $this->pendingItemState = null;

        $this->activeUserId = $this->nextUserId($this->activeUserId);
        $this->movesRemaining = self::MAX_MOVES_PER_TURN;

        $this->turnNumber++;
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
