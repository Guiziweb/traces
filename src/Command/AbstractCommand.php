<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Guiziweb\Traces\Config\Configuration;
use Guiziweb\Traces\Config\ConfigurationLoader;
use Guiziweb\Traces\Storage\JsonStore;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

abstract class AbstractCommand extends Command
{
    protected SymfonyStyle $io;

    protected Configuration $configuration;

    private int $startedAt;

    public function __construct(
        protected readonly JsonStore $store,
        private readonly ConfigurationLoader $configurationLoader,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this->addOption('config', 'c', InputOption::VALUE_OPTIONAL, 'Path to the configuration file', 'config.dist.yml');
    }

    #[\Override]
    protected function initialize(InputInterface $input, OutputInterface $output): void
    {
        $this->io = new SymfonyStyle($input, $output);
        $this->configuration = $this->configurationLoader->load($input->getOption('config'));
        $this->startedAt = time();
    }

    protected function done(string $message): int
    {
        $this->io->success(sprintf('%s in %ds.', $message, time() - $this->startedAt));

        return Command::SUCCESS;
    }
}
