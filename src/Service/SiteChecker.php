<?php

namespace App\Service;

use App\Entity\CheckResult;
use App\Entity\Site;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Performs one HTTP availability check of a site and stores the outcome.
 *
 * A site is "up" when the final response (after redirects) has a status below 400.
 * Network errors, DNS failures and timeouts count as "down" and keep the error message.
 */
final class SiteChecker
{
    private const int MAX_ERROR_LENGTH = 1024;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly EntityManagerInterface $entityManager,
        private readonly ClockInterface $clock,
        #[Autowire(env: 'float:SITE_CHECK_TIMEOUT')]
        private readonly float $timeout,
    ) {
    }

    public function check(Site $site): CheckResult
    {
        $checkedAt = $this->clock->now();
        $startedAt = hrtime(true);
        $statusCode = null;
        $error = null;

        try {
            $response = $this->httpClient->request('GET', $site->getUrl(), [
                'timeout' => $this->timeout,
                'max_duration' => $this->timeout,
                'max_redirects' => 5,
                'headers' => ['User-Agent' => 'SiteMonitor/1.0'],
            ]);
            // Waits for the response headers only: we measure time to first byte and don't need the body.
            $statusCode = $response->getStatusCode();
            $response->cancel();
        } catch (TransportExceptionInterface $e) {
            $error = mb_substr($e->getMessage(), 0, self::MAX_ERROR_LENGTH);
        }

        $responseTimeMs = intdiv(hrtime(true) - $startedAt, 1_000_000);
        $isUp = null !== $statusCode && $statusCode < 400;

        $result = new CheckResult($site, $checkedAt, $isUp, $responseTimeMs, $statusCode, $error);
        $site->recordCheck($result);

        $this->entityManager->persist($result);
        $this->entityManager->flush();

        return $result;
    }
}
