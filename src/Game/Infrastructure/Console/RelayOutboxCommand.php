<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Console;

use App\Game\Infrastructure\Outbox\OutboxRelay;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Lock\LockFactory;
use Symfony\Contracts\Service\ResetInterface;

#[AsCommand(name: 'app:outbox:relay', description: 'Publikuje eventy z outboxu do Mercure.')]
final class RelayOutboxCommand extends Command
{
    public function __construct(
        private readonly OutboxRelay $relay,
        private readonly LockFactory $lockFactory,
        #[Autowire(service: 'services_resetter')]
        private readonly ResetInterface $resetter,
        private readonly LoggerInterface $logger
    )
    {
        return parent::__construct();
    }

    protected function configure() : void
    {
        $this->addOption('once', null, InputOption::VALUE_NONE, 'Spracuje outbox a skončí')
            ->addOption('batch', null, InputOption::VALUE_REQUIRED, 'Veľkosť dávky', '100')
            ->addOption('sleep', null, InputOption::VALUE_REQUIRED, 'Pauza pri prázdnom outboxe (ms)', '200')
            ->addOption('time-limit', null, InputOption::VALUE_REQUIRED, 'Skončiť po N sekundách (0 = nikdy)', '0');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $lock = $this->lockFactory->createLock('outbox-relay');

        if (!$lock->acquire())
        {
            $output->writeln('<error>Relay už beží.</error>');
            return Command::FAILURE;
        }

        $limit = (int) $input->getOption('time-limit');
        $deadline = $limit > 0 ? time() + $limit : null;

        try {
            do {
                try {
                    $published = $this->relay->publishPending((int) $input->getOption('batch'));
                } catch (\Throwable $e) {
                    $this->logger->critical('Outbox relay zlyhal: {m}', ['m' => $e->getMessage(), 'exception' => $e]);
                    $published = 0;
                    usleep(1_000_000);
                }

                $this->resetter->reset();

                if ($input->getOption('once'))
                    break;

                if ($published === 0)
                    usleep((int) $input->getOption('sleep') * 1000);
            } while($deadline === null || time() < $deadline);
        } finally {
            $lock->release();
        }

        return Command::SUCCESS;
    }
}
