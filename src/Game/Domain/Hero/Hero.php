<?php

declare(strict_types=1);

namespace App\Game\Domain\Hero;

use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Inventory\Inventory;
use App\Game\Domain\Inventory\InventorySlot;
use App\Game\Domain\Item\Item;
use App\Game\Domain\Item\Treasure;

class Hero
{
    private Health $health;
    private Inventory $inventory;

    public function __construct(
        private Position $position,
        int $health,
        ?Inventory $inventory = null
    )
    {
        $this->health = Health::of($health);
        $this->inventory = $inventory ?? new Inventory();
    }

    public function position() : Position
    {
        return $this->position;
    }

    public function moveTo(Position $position) : void
    {
        $this->position = $position;
    }

    public function health() : Health
    {
        return $this->health;
    }

    public function heal(int $by = 1) : void
    {
        $this->health = $this->health->increase($by);
    }

    public function healFully() : void
    {
        $this->health = $this->health->healFully();
    }

    public function loseHealth() : void
    {
        $this->health = $this->health->decrease();
    }

    public function inventory() : Inventory
    {
        return $this->inventory;
    }

    public function canCarry(Item $item): bool
    {
        return $this->inventory->hasSpaceFor($item);
    }

    public function carry(Item $item): void
    {
        $this->inventory = $this->inventory->with($item);
    }

    public function acquire(Item $item, ?InventorySlot $discard = null): ?Item
    {
        $acquisition = $this->inventory->acquire($item, $discard);
        $this->inventory = $acquisition->inventory;

        return $acquisition->left;
    }

    public function openChest(Treasure $loot): void
    {
        $this->inventory = $this->inventory->openChest($loot);
    }
}
