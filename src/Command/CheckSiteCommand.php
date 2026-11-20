<?php

namespace App\Command;

use App\Entity\Site;
use App\Repository\SiteRepository;
use App\Service\SiteChecker;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:site:check',
    description: 'Checks one site right now, bypassing the queue. Exits with 1 when the site is down.',
)]
final class CheckSiteCommand
{
    public function __construct(
        private readonly SiteRepository $siteRepository,
        private readonly SiteChecker $siteChecker,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Site ID or its exact URL')]
        string $site,
    ): int {
        $entity = $this->findSite($site);
        if (null === $entity) {
            $io->error(\sprintf('Site "%s" not found.', $site));

            return Command::INVALID;
        }

        $result = $this->siteChecker->check($entity);

        $io->definitionList(
            ['Site' => \sprintf('#%d %s (%s)', $entity->getId(), $entity->getName(), $entity->getUrl())],
            ['Status' => $result->isUp() ? 'UP' : 'DOWN'],
            ['HTTP code' => $result->getStatusCode() ?? '-'],
            ['Response time' => $result->getResponseTimeMs().' ms'],
            ['Error' => $result->getError() ?? '-'],
        );

        return $result->isUp() ? Command::SUCCESS : Command::FAILURE;
    }

    private function findSite(string $idOrUrl): ?Site
    {
        return ctype_digit($idOrUrl)
            ? $this->siteRepository->find((int) $idOrUrl)
            : $this->siteRepository->findOneBy(['url' => $idOrUrl]);
    }
}
