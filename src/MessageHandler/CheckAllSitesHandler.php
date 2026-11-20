<?php

namespace App\MessageHandler;

use App\Message\CheckAllSites;
use App\Message\CheckSite;
use App\Repository\SiteRepository;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
final class CheckAllSitesHandler
{
    public function __construct(
        private readonly SiteRepository $siteRepository,
        private readonly MessageBusInterface $bus,
    ) {
    }

    public function __invoke(CheckAllSites $message): void
    {
        foreach ($this->siteRepository->findActiveIds() as $siteId) {
            $this->bus->dispatch(new CheckSite($siteId));
        }
    }
}
