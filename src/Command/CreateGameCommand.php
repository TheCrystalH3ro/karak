<?php

declare(strict_types=1);

namespace App\Command;

use App\Common\Position;
use App\Entity\Hero;
use App\Entity\Models\GameSession;
use App\Entity\Models\HeroRecord;
use App\Entity\Models\User;
use App\Entity\Tiles\TunnelTile;
use App\Enums\Direction;
use App\Enums\GameState;
use App\Records\DungeonRecord;
use App\Repository\GameSessionRepositoryInterface;
use App\Repository\HeroRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Serializer\DungeonSerializer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:game:create', description: 'Vytvorí hru s uvedenými hráčmi (vývojársky nástroj).')]
final class CreateGameCommand extends Command
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly GameSessionRepositoryInterface $gameSessionRepository,
        private readonly HeroRepositoryInterface $heroRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly DungeonSerializer $dungeonSerializer
    )
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('usernames', InputArgument::IS_ARRAY | InputArgument::REQUIRED, 'Mená hráčov')
            ->addOption('password', null, InputOption::VALUE_REQUIRED, 'Heslo pre novovytvorených používateľov', 'heslo1234');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $usernames = array_values(array_unique($input->getArgument('usernames')));

        if (count($usernames) < 2)
        {
            $io->error('Zadaj aspoň dvoch rôznych hráčov.');
            return Command::INVALID;
        }

        $users = array_map(fn (string $name) => $this->findOrCreateUser($name, (string) $input->getOption('password')), $usernames);

        $startTile = new TunnelTile([Direction::North, Direction::East, Direction::South, Direction::West]);
        $dungeonState = $this->dungeonSerializer->serialize(
            new DungeonRecord([(string) new Position(0, 0) => $startTile], [])
        );

        $firstUserId = min(array_map(fn (User $u) => $u->getId(), $users));

        $session = new GameSession($dungeonState, $firstUserId, GameState::Active);
        $this->gameSessionRepository->save($session);

        foreach($users as $user)
        {
            $this->heroRepository->save(new HeroRecord($session, $user, 0, 0, Hero::MAX_HEALTH));
        }

        $io->success(sprintf('Hra %d vytvorená.', $session->getId()));
        $io->table(
            ['userId', 'username'],
            array_map(fn (User $u) => [$u->getId(), $u->getUsername()], $users)
        );

        return Command::SUCCESS;
    }

    private function findOrCreateUser(string $username, string $password): User
    {
        $existing = $this->userRepository->findByUsername($username);

        if ($existing !== null)
            return $existing;

        $user = new User($username);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $this->userRepository->save($user);

        return $user;
    }
}
