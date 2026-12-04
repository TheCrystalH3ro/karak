<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Console;

use App\Game\Infrastructure\Outbox\OutboxMessageRepository;
use App\Shared\Domain\Clock;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:outbox:prune', description: 'Zmaže už publikované správy outboxu.')]
final class PruneOutboxCommand extends Command
{
    public function __construct(
        private readonly OutboxMessageRepository $messages,
        private readonly Clock $clock
    )
    {
        return parent::__construct();
    }

    protected function configure()
    {
        $this->addOption('days', null, InputOption::VALUE_REQUIRED, 'Zmaž publikované staršie ako N dní', '7');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $deleted = $this->messages->deletePublishedBefore(
            $this->clock->now()->modify('-' . (int) $input->getOption('days') . ' days')
        );

        $output->writeln("Zmazaných $deleted");

        return Command::SUCCESS;
    }
}
