<?php

declare(strict_types=1);

namespace PrestaShop\Traces\Command;

use DateTimeImmutable;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class GenerateContributorsCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this
            ->setName('traces:generate:contributors')
            ->setDescription('Generate contributors statistics from merged PRs')
            ->addOption(
                'ghtoken',
                null,
                InputOption::VALUE_OPTIONAL,
                '',
                isset($_ENV['GH_TOKEN']) ? (string) $_ENV['GH_TOKEN'] : null,
            )
            ->addOption('config', 'c', InputOption::VALUE_OPTIONAL, '', 'config.dist.yml');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        parent::execute($input, $output);

        if (!file_exists(self::FILE_CONTRIBUTORS_COMMITS)) {
            $this->output->writeLn(sprintf(
                '%s is missing. Please execute `php bin/console traces:fetch:contributors`',
                self::FILE_CONTRIBUTORS_COMMITS,
            ));

            return 1;
        }

        if (!file_exists(self::FILE_PULLREQUESTS)) {
            $this->output->writeLn(sprintf(
                '%s is missing. Please execute `php bin/console traces:fetch:pullrequests:merged`',
                self::FILE_PULLREQUESTS,
            ));

            return 1;
        }

        $contributors = json_decode(file_get_contents(self::FILE_CONTRIBUTORS_COMMITS) ?: '', true);
        unset($contributors['updatedAt']);
        foreach ($contributors as $key => $contributor) {
            $contributors[$key]['mergedPullRequests'] = 0;
            $contributors[$key]['mergedPullRequestsByYear'] = [];

            foreach (array_keys(self::REPOSITORIES_CATEGORIES) as $section) {
                $contributors[$key]['categories'][$section] = [
                    'total' => 0,
                    'byYear' => [],
                    'repositories' => [],
                    'repositoriesByYear' => [],
                ];
            }
            $contributors[$key]['repositories'] = [];
            $contributors[$key]['repositoriesByYear'] = [];
        }

        $data = json_decode(file_get_contents(self::FILE_PULLREQUESTS) ?: '', true);
        $data = $data['pullRequests'];
        $this->output->writeLn([
            sprintf(
                '=== Data : %d PRs processed',
                count($data),
            ),
        ]);

        $this->fetchConfiguration($input->getOption('config'));

        $numPRRemoved = 0;
        foreach ($data as $pullRequestData) {
            // Is the PR is not merged ?
            if ($pullRequestData['state'] !== 'MERGED') {
                ++$numPRRemoved;

                continue;
            }

            // Is a user a bot ?
            $authorLogin = $pullRequestData['author']['login'] ?? '';
            if (!$this->configKeepExcludedUsers && in_array($authorLogin, $this->configExclusions, true)) {
                ++$numPRRemoved;

                continue;
            }

            if (!isset($contributors[$authorLogin])) {
                continue;
            }

            $mergedAt = strtotime($pullRequestData['mergedAt'] ?? '');
            if ($mergedAt === false) {
                ++$numPRRemoved;

                continue;
            }

            $yearMerged = date('Y', $mergedAt);
            $repository = $pullRequestData['repository']['name'];
            $section = array_reduce(
                array_keys(self::REPOSITORIES_CATEGORIES),
                function (string $carry, string $item) use ($repository): string {
                    return in_array($repository, self::REPOSITORIES_CATEGORIES[$item], true) ? $item : $carry;
                },
                'others',
            );

            self::bumpPair(
                $contributors[$authorLogin]['mergedPullRequests'],
                $contributors[$authorLogin]['mergedPullRequestsByYear'],
                $yearMerged,
            );

            // Repositories
            if (!array_key_exists($repository, $contributors[$authorLogin]['repositories'])) {
                $contributors[$authorLogin]['repositories'][$repository] = 0;
                $contributors[$authorLogin]['repositoriesByYear'][$repository] = [];
            }
            self::bumpPair(
                $contributors[$authorLogin]['repositories'][$repository],
                $contributors[$authorLogin]['repositoriesByYear'][$repository],
                $yearMerged,
            );

            // Section : Total
            $cat = &$contributors[$authorLogin]['categories'][$section];
            self::bumpPair($cat['total'], $cat['byYear'], $yearMerged);

            // Section : Repositories
            if (!array_key_exists($repository, $cat['repositories'])) {
                $cat['repositories'][$repository] = 0;
                $cat['repositoriesByYear'][$repository] = [];
            }
            self::bumpPair($cat['repositories'][$repository], $cat['repositoriesByYear'][$repository], $yearMerged);
            unset($cat);
        }

        $this->output->writeLn([
            sprintf(
                '=== Data : %d PRs removed (PR Not in Status = Merged || PR has a Bot Author || PR has no valid merge date)',
                $numPRRemoved,
            ),
            '',
        ]);

        $this->writeFileContributorsPRs($contributors);

        return 0;
    }

    /**
     * @param array<string, array{mergedPullRequests: int}> $contributors
     */
    protected function writeFileContributorsPRs(array $contributors): void
    {
        // Clean 0-contributions
        foreach ($contributors as $key => $contributor) {
            if ($contributor['mergedPullRequests'] === 0) {
                unset($contributors[$key]);
            }
        }

        // Sort by contributions
        uasort($contributors, function (array $contributorA, array $contributorB): int {
            return $contributorB['mergedPullRequests'] <=> $contributorA['mergedPullRequests'];
        });
        $contributors['updatedAt'] = (new DateTimeImmutable())->format(\DATE_ATOM);
        file_put_contents(self::FILE_CONTRIBUTORS_PRS, json_encode($contributors, \JSON_PRETTY_PRINT));
    }

    /**
     * Increments a scalar counter AND its parallel year map (additive-strict pattern).
     *
     * @param array<string, int> $byYear
     */
    private static function bumpPair(int &$scalar, array &$byYear, string $year): void
    {
        ++$scalar;
        if (!isset($byYear[$year])) {
            $byYear[$year] = 0;
            krsort($byYear);
        }
        ++$byYear[$year];
    }
}
