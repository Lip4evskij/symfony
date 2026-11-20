<?php

namespace App\Command;

use App\Repository\CheckResultRepository;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:checks:prune', description: 'Deletes check results older than the given number of days.')]
final class PruneChecksCommand
{
    public function __construct(
        private readonly CheckResultRepository $checkResultRepository,
        private readonly ClockInterface $clock,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Keep checks from the last N days')]
        int $days = 30,
    ): int {
        if ($days < 1) {
            $io->error('--days must be at least 1.');

            return Command::INVALID;
        }

        $before = $this->clock->now()->modify(\sprintf('-%d days', $days));
        $deleted = $this->checkResultRepository->deleteOlderThan($before);

        $io->success(\sprintf('Deleted %d check(s) older than %s.', $deleted, $before->format('Y-m-d H:i T')));

        return Command::SUCCESS;
    }
}
