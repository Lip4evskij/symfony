<?php

namespace App\Tests\MessageHandler;

use App\Entity\CheckResult;
use App\Entity\Site;
use App\Message\CheckAllSites;
use App\Message\CheckSite;
use App\Tests\Support\ResetDatabase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

/**
 * Scheduler tick → CheckAllSites → one CheckSite per active site on "async" → worker stores results.
 */
final class SiteCheckFlowTest extends KernelTestCase
{
    use ResetDatabase;

    public function testTickQueuesOneCheckPerActiveSite(): void
    {
        self::bootKernel();
        $up = $this->createSite('https://up.test', true);
        $down = $this->createSite('https://down.test', true);
        $this->createSite('https://broken.test', false);

        self::getContainer()->get(MessageBusInterface::class)->dispatch(new CheckAllSites());

        $queued = array_map(
            static fn ($envelope) => $envelope->getMessage(),
            $this->asyncTransport()->getSent(),
        );
        self::assertEquals([new CheckSite($up->getId()), new CheckSite($down->getId())], $queued);
    }

    public function testWorkerChecksQueuedSitesAndStoresResults(): void
    {
        self::bootKernel();
        $up = $this->createSite('https://up.test', true);
        $down = $this->createSite('https://down.test', true);
        $bus = self::getContainer()->get(MessageBusInterface::class);
        $bus->dispatch(new CheckAllSites());

        $this->consumeAsync(2);

        self::em()->clear();
        self::assertTrue(self::em()->find(Site::class, $up->getId())->isUp());
        self::assertFalse(self::em()->find(Site::class, $down->getId())->isUp());
        self::assertSame(2, self::em()->getRepository(CheckResult::class)->count([]));
    }

    public function testCheckOfDeletedOrPausedSiteIsSkipped(): void
    {
        self::bootKernel();
        $paused = $this->createSite('https://up.test', false);
        $bus = self::getContainer()->get(MessageBusInterface::class);
        $bus->dispatch(new CheckSite($paused->getId()));
        $bus->dispatch(new CheckSite(999_999));

        $this->consumeAsync(2);

        self::assertSame(0, self::em()->getRepository(CheckResult::class)->count([]));
    }

    private function consumeAsync(int $limit): void
    {
        $tester = new CommandTester((new Application(self::$kernel))->find('messenger:consume'));
        // --no-reset without a value: resetting services between messages would also wipe the in-memory queue.
        $tester->execute(['receivers' => ['async'], '--limit' => $limit, '--time-limit' => 5, '--no-reset' => null]);
        $tester->assertCommandIsSuccessful();
        self::assertSame(0, $this->failedMessageCount(), 'A message handler failed.');
    }

    private function failedMessageCount(): int
    {
        return (int) self::em()->getConnection()
            ->fetchOne("SELECT COUNT(*) FROM messenger_messages WHERE queue_name = 'failed'");
    }

    private function asyncTransport(): InMemoryTransport
    {
        return self::getContainer()->get('messenger.transport.async');
    }

    private function createSite(string $url, bool $active): Site
    {
        $site = new Site($url, $url);
        $site->setIsActive($active);
        self::em()->persist($site);
        self::em()->flush();

        return $site;
    }
}
