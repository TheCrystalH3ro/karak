<?php

declare(strict_types=1);

namespace App\Entity;

use App\Common\Position;

class Hero
{
    public const MAX_HEALTH = 5;

    private Inventory $inventory;

    public function __construct(
        private Position $position,
        private int $health,
        ?Inventory $inventory = null
    )
    {
        $this->inventory = $inventory ?? new Inventory();
    }

    public function getPosition() : Position
    {
        return $this->position;
    }

    public function setPosition(Position $position) : void
    {
        $this->position = $position;
    }

    public function getHealth() : int
    {
        return $this->health;
    }

    public function increaseHealth($amount = 1) : void
    {
        if (($this->health + $amount) > self::MAX_HEALTH)
        {
            $this->healFully();
            return;
        }

        $this->health += $amount;
    }

    public function healFully() : void
    {
        $this->health = self::MAX_HEALTH;
    }

    public function decreaseHealth() : void
    {
        $this->health = max(0, $this->health - 1);
    }

    public function getInventory() : Inventory
    {
        return $this->inventory;
    }
}
