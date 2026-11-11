<?php

declare(strict_types=1);

namespace App\Entity;

use App\Signals\TokenActionSignal;

interface Token extends SerializableEntity
{
    public function onTokenCollision() : ?TokenActionSignal;

    public function toPublicArray(): array;
}
