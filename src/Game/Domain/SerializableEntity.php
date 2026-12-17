<?php

declare(strict_types=1);

namespace App\Game\Domain;

interface SerializableEntity
{
    public function serialize(): array;
    public function typeName() : string;
}
