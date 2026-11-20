<?php

namespace App\Tests\Service;

use App\Entity\CheckResult;
use App\Entity\Site;
use App\Service\SiteChecker;
use App\Tests\Support\ResetDatabase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

final class SiteCheckerTest extends KernelTestCase
{
    use ClockSensitiveTrait;
    use ResetDatabase;

    public function testSuccessfulResponseMarksSiteUp(): void
    {
        self::mockTime('2026-11-20 12:00:00');
        $site = $this->createSite('https://up.test/health');

        $result = self::getContainer()->get(SiteChecker::class)->check($site);

        self::assertTrue($result->isUp());
        self::assertSame(200, $result->getStatusCode());
        self::assertNull($result->getError());
        self::assertGreaterThanOrEqual(0, $result->getResponseTimeMs());
        self::assertEquals(new \DateTimeImmutable('2026-11-20 12:00:00'), $result->getCheckedAt());

        self::em()->clear();
        $stored = self::em()->find(Site::class, $site->getId());
        self::assertTrue($stored->isUp());
        self::assertEquals(new \DateTimeImmutable('2026-11-20 12:00:00'), $stored->getLastCheckedAt());
        self::assertSame(1, self::em()->getRepository(CheckResult::class)->count(['site' => $stored]));
    }

    public function testServerErrorMarksSiteDown(): void
    {
        $site = $this->createSite('https://broken.test');

        $result = self::getContainer()->get(SiteChecker::class)->check($site);

        self::assertFalse($result->isUp());
        self::assertSame(503, $result->getStatusCode());
        self::assertNull($result->getError());
        self::assertFalse($site->isUp());
    }

    public function testTransportErrorMarksSiteDownAndKeepsMessage(): void
    {
        $site = $this->createSite('https://down.test');

        $result = self::getContainer()->get(SiteChecker::class)->check($site);

        self::assertFalse($result->isUp());
        self::assertNull($result->getStatusCode());
        self::assertStringContainsString('Could not resolve host', (string) $result->getError());
    }

    private function createSite(string $url): Site
    {
        self::bootKernel();
        $site = new Site($url, 'Test site');
        self::em()->persist($site);
        self::em()->flush();

        return $site;
    }
}
