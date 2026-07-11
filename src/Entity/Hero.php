<?php

declare(strict_types=1);

namespace App\Entity;

use App\Common\Position;

class Hero
{
    public const MAX_HEALTH = 5;

    public function __construct(
        private Position $position,
        private int $health
    )
    {}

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

    public function decreaseHealth() : void
    {
        $this->health--;
    }
}
