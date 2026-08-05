<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Command;

use PrestaShop\Traces\Storage\DataFile;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'traces:fetch:security-advisories',
    description: 'Fetch published security advisories and their credits from Github',
)]
class FetchSecurityAdvisoriesCommand extends AbstractCommand
{
    /** @var array<string> */
    protected array $orgRepositories = [];

    protected function configure(): void
    {
        parent::configure();
        $this
            ->addOption('repository', 'r', InputOption::VALUE_OPTIONAL, 'GitHub repository');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        parent::execute($input, $output);

        $repository = $input->getOption('repository');
        if (!empty($repository)) {
            $this->orgRepositories = [$repository];
        } else {
            $this->orgRepositories = $this->store->read(DataFile::Repositories);
        }

        $time = time();
        $this->output->writeLn([count($this->orgRepositories) . ' repositories to scan.']);
        $this->fetchOrgSecurityAdvisories();
        $this->output->writeLn(['', 'Output generated in ' . (time() - $time) . 's.']);

        return 0;
    }

    protected function fetchOrgSecurityAdvisories(): void
    {
        $advisories = [];
        $this->store->remove(DataFile::SecurityAdvisories);

        foreach ($this->orgRepositories as $repository) {
            $nodes = $this->rest->getRepoSecurityAdvisories($this->configuration->organization, $repository);

            foreach ($nodes as $node) {
                // Withdrawn advisories no longer stand
                if (!empty($node['withdrawn_at'])) {
                    continue;
                }

                $credits = [];
                foreach ($node['credits_detailed'] ?? [] as $credit) {
                    if (($credit['state'] ?? '') !== 'accepted') {
                        continue;
                    }
                    $user = $credit['user'] ?? [];
                    if (empty($user['login'])) {
                        continue;
                    }
                    $credits[] = [
                        'login' => $user['login'],
                        'avatar_url' => $user['avatar_url'] ?? null,
                        'html_url' => $user['html_url'] ?? null,
                        'type' => $credit['type'] ?? null,
                    ];
                }

                $advisories[] = [
                    'ghsa_id' => $node['ghsa_id'] ?? null,
                    'cve_id' => $node['cve_id'] ?? null,
                    'summary' => $node['summary'] ?? null,
                    'severity' => $node['severity'] ?? null,
                    'published_at' => $node['published_at'] ?? null,
                    'html_url' => $node['html_url'] ?? null,
                    'repository' => $repository,
                    'credits' => $credits,
                ];
            }

            $this->output->writeLn([
                'Repository : ' . $this->configuration->organization . '/' . $repository
                . ' > Advisories: ' . count($nodes)
                . ' - Total: ' . count($advisories)]);
        }

        $this->store->write(DataFile::SecurityAdvisories, $advisories);
    }
}
