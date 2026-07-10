<?php

declare(strict_types=1);

namespace App\Entity;

use App\Signals\TokenActionSignal;

interface Token
{
    public function onTokenCollision() : ?TokenActionSignal;
    public function serialize(): array;
}
