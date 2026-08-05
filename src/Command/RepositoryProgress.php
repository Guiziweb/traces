<?php

declare(strict_types=1);

namespace Guiziweb\Traces\Command;

use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Output\OutputInterface;

final class RepositoryProgress
{
    private readonly ProgressBar $bar;

    public function __construct(
        private readonly OutputInterface $output,
        int $repositoryCount,
    ) {
        $this->bar = new ProgressBar($output, $repositoryCount);
        $this->bar->setFormat(' %current%/%max% [%bar%] %message%');
        $this->bar->setMessage('');
    }

    public function start(): void
    {
        $this->bar->start();
    }

    public function startRepository(string $repository): void
    {
        $this->bar->setMessage($repository);
        $this->bar->display();
    }

    public function advance(): void
    {
        $this->bar->advance();
    }

    public function page(string $repository, int $fetched, int $total): void
    {
        if (!$this->output->isVerbose()) {
            return;
        }

        $this->output->writeLn(sprintf("\n  %s: %d/%d", $repository, $fetched, $total));
    }

    public function finish(): void
    {
        $this->bar->setMessage('');
        $this->bar->finish();
        $this->output->writeLn('');
    }
}
