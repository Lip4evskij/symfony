<?php

namespace App\Tests\Command;

use App\Entity\CheckResult;
use App\Entity\Site;
use App\Tests\Support\ResetDatabase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class CommandsTest extends KernelTestCase
{
    use ClockSensitiveTrait;
    use ResetDatabase;

    public function testCheckSiteByIdWhenUp(): void
    {
        self::bootKernel();
        $site = $this->createSite('https://up.test', 'Up');

        $tester = $this->command('app:site:check');
        $tester->execute(['site' => (string) $site->getId()]);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('UP', $tester->getDisplay());
        self::assertStringContainsString('200', $tester->getDisplay());
        self::assertSame(1, self::em()->getRepository(CheckResult::class)->count([]));
    }

    public function testCheckSiteByUrlWhenDownFails(): void
    {
        self::bootKernel();
        $this->createSite('https://down.test', 'Down');

        $tester = $this->command('app:site:check');
        $tester->execute(['site' => 'https://down.test']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('DOWN', $tester->getDisplay());
        self::assertStringContainsString('Could not resolve host', $tester->getDisplay());
    }

    public function testCheckUnknownSite(): void
    {
        self::bootKernel();

        $tester = $this->command('app:site:check');
        $tester->execute(['site' => '42']);

        self::assertSame(Command::INVALID, $tester->getStatusCode());
        self::assertStringContainsString('not found', $tester->getDisplay());
    }

    public function testReportShowsUptimeForPeriod(): void
    {
        self::mockTime('2026-11-20 12:00:00');
        self::bootKernel();
        $site = $this->createSite('https://example.com', 'Example');
        $this->createSite('https://idle.example', 'Idle');
        $this->createCheck($site, '2026-11-20 11:00:00', true, 100);
        $this->createCheck($site, '2026-11-20 10:00:00', true, 200);
        $this->createCheck($site, '2026-11-20 09:00:00', true, 300);
        $this->createCheck($site, '2026-11-20 08:00:00', false, 400);
        $this->createCheck($site, '2026-11-18 08:00:00', false, 9000); // outside the 24h window

        $tester = $this->command('app:report');
        $tester->execute([]);

        $tester->assertCommandIsSuccessful();
        $display = $tester->getDisplay();
        self::assertMatchesRegularExpression('~Example\s+https://example\.com\s+4\s+1\s+75\.00 %\s+250 ms~', $display);
        self::assertMatchesRegularExpression('~Idle\s+https://idle\.example\s+0\s+0\s+-\s+-~', $display);
    }

    public function testReportWithLongerPeriodIncludesOlderChecks(): void
    {
        self::mockTime('2026-11-20 12:00:00');
        self::bootKernel();
        $site = $this->createSite('https://example.com', 'Example');
        $this->createCheck($site, '2026-11-20 11:00:00', true, 100);
        $this->createCheck($site, '2026-11-18 08:00:00', false, 300);

        $tester = $this->command('app:report');
        $tester->execute(['--hours' => '72']);

        self::assertMatchesRegularExpression('~https://example\.com\s+2\s+1\s+50\.00 %\s+200 ms~', $tester->getDisplay());
    }

    public function testPruneDeletesOnlyOldChecks(): void
    {
        self::mockTime('2026-11-20 12:00:00');
        self::bootKernel();
        $site = $this->createSite('https://example.com', 'Example');
        $this->createCheck($site, '2026-10-01 00:00:00', true, 100);
        $this->createCheck($site, '2026-10-20 11:59:00', true, 100);
        $this->createCheck($site, '2026-10-21 12:00:00', true, 100);
        $this->createCheck($site, '2026-11-20 11:00:00', true, 100);

        $tester = $this->command('app:checks:prune');
        $tester->execute([]);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('Deleted 2 check(s)', $tester->getDisplay());
        self::assertSame(2, self::em()->getRepository(CheckResult::class)->count([]));
    }

    public function testPruneWithCustomDays(): void
    {
        self::mockTime('2026-11-20 12:00:00');
        self::bootKernel();
        $site = $this->createSite('https://example.com', 'Example');
        $this->createCheck($site, '2026-11-18 00:00:00', true, 100);
        $this->createCheck($site, '2026-11-20 11:00:00', true, 100);

        $tester = $this->command('app:checks:prune');
        $tester->execute(['--days' => '1']);

        self::assertStringContainsString('Deleted 1 check(s)', $tester->getDisplay());
    }

    private function command(string $name): CommandTester
    {
        return new CommandTester((new Application(self::$kernel))->find($name));
    }

    private function createSite(string $url, string $name): Site
    {
        $site = new Site($url, $name);
        self::em()->persist($site);
        self::em()->flush();

        return $site;
    }

    private function createCheck(Site $site, string $at, bool $isUp, int $responseTimeMs): void
    {
        self::em()->persist(new CheckResult($site, new \DateTimeImmutable($at), $isUp, $responseTimeMs, $isUp ? 200 : 500));
        self::em()->flush();
    }
}
