<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon;

use App\Game\Domain\Dungeon\Signal\TokenActionSignal;
use App\Game\Domain\SerializableEntity;

interface Token extends SerializableEntity
{
    public function onTokenCollision() : ?TokenActionSignal;

    public function toPublicArray(): array;
}
