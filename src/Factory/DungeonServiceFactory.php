<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\Models\GameSession;
use App\Game\Dice;
use App\Game\TileBag;
use App\Game\TokenBag;
use App\Manager\DungeonManager;
use App\Serializer\DungeonSerializer;
use App\Service\CombatResolver;
use App\Service\DungeonService;

final class DungeonServiceFactory
{
    public function __construct(
        private readonly DungeonSerializer $serializer,
        private readonly TileBag $tileBag,
        private readonly TokenBag $tokenBag,
        private readonly Dice $dice
    ) {
    }

    public function createFor(GameSession $session) : DungeonService
    {
        $record = $this->serializer->deserialize($session->getDungeonState());

        $dungeonManager = new DungeonManager($record->getTiles(), $record->getTokens(), $this->tokenBag);
        $combatResolver = new CombatResolver($this->dice);

        return new DungeonService($dungeonManager, $combatResolver, $this->tileBag);
    }
}
