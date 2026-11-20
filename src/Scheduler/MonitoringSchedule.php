<?php

namespace App\Scheduler;

use App\Message\CheckAllSites;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Consumed with: messenger:consume scheduler_monitoring.
 */
#[AsSchedule('monitoring')]
final class MonitoringSchedule implements ScheduleProviderInterface
{
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly LockFactory $lockFactory,
    ) {
    }

    public function getSchedule(): Schedule
    {
        return (new Schedule())
            ->add(RecurringMessage::every('1 minute', new CheckAllSites()))
            // Remember the last run so a restarted worker doesn't fire a burst of missed runs...
            ->stateful($this->cache)
            ->processOnlyLastMissedRun(true)
            // ...and only one worker emits the tick when several of them are running.
            ->lock($this->lockFactory->createLock('schedule_monitoring'));
    }
}
