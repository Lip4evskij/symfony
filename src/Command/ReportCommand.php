<?php

namespace App\Command;

use App\Repository\CheckResultRepository;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:report', description: 'Shows uptime and average response time per site.')]
final class ReportCommand
{
    public function __construct(
        private readonly CheckResultRepository $checkResultRepository,
        private readonly ClockInterface $clock,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Report period in hours')]
        int $hours = 24,
    ): int {
        if ($hours < 1) {
            $io->error('--hours must be at least 1.');

            return Command::INVALID;
        }

        $since = $this->clock->now()->modify(\sprintf('-%d hours', $hours));
        $report = $this->checkResultRepository->uptimeSince($since);

        $io->title(\sprintf('Uptime for the last %d h (since %s)', $hours, $since->format('Y-m-d H:i T')));

        if ([] === $report) {
            $io->note('No sites yet.');

            return Command::SUCCESS;
        }

        $rows = [];
        foreach ($report as $site) {
            $uptime = $site->uptimePercent();
            $rows[] = [
                $site->siteId,
                $site->name,
                $site->url,
                $site->checks,
                $site->failedChecks(),
                null === $uptime ? '-' : number_format($uptime, 2).' %',
                null === $site->avgResponseMs ? '-' : $site->avgResponseMs.' ms',
            ];
        }

        $io->table(['ID', 'Name', 'URL', 'Checks', 'Failed', 'Uptime', 'Avg response'], $rows);

        return Command::SUCCESS;
    }
}
