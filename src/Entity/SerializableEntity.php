<?php

declare(strict_types=1);

namespace App\Entity;

interface SerializableEntity
{
    public function serialize(): array;
    public function getTypeName() : string;
}
