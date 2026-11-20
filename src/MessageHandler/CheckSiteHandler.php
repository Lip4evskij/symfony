<?php

namespace App\MessageHandler;

use App\Message\CheckSite;
use App\Repository\SiteRepository;
use App\Service\SiteChecker;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class CheckSiteHandler
{
    public function __construct(
        private readonly SiteRepository $siteRepository,
        private readonly SiteChecker $siteChecker,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(CheckSite $message): void
    {
        $site = $this->siteRepository->find($message->siteId);

        // The site may have been deleted or paused after the message was queued.
        if (null === $site || !$site->isActive()) {
            $this->logger->info('Skipping check of site {id}: deleted or inactive.', ['id' => $message->siteId]);

            return;
        }

        $this->siteChecker->check($site);
    }
}
