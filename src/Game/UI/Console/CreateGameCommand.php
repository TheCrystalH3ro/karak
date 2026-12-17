<?php

declare(strict_types=1);

namespace App\Game\UI\Console;

use App\Game\Domain\GameRepository;
use App\Game\Domain\NewGame;
use App\Game\Domain\PlayerId;
use App\Identity\User;
use App\Identity\UserRepository;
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
        private readonly UserRepository $userRepository,
        private readonly GameRepository $games,
        private readonly UserPasswordHasherInterface $passwordHasher,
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

        $id = $this->games->create(NewGame::standard(array_map(fn (User $user) => new PlayerId($user->id()), $users)));

        $io->success(sprintf('Hra %d vytvorená.', $id->value));
        $io->table(['userId', 'username'], array_map(fn (User $user) => [$user->id(), $user->username()], $users));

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
