<?php

declare(strict_types=1);

namespace App\Events;

interface SerializableEvent
{
    public function toPayload() : array;
}
