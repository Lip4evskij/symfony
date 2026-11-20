<?php

namespace App\Tests\Support;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Before;

/**
 * Empties the app tables before each test. Use in KernelTestCase/WebTestCase subclasses.
 */
trait ResetDatabase
{
    #[Before]
    protected function resetDatabase(): void
    {
        static::bootKernel();
        static::getContainer()->get(EntityManagerInterface::class)->getConnection()
            ->executeStatement('TRUNCATE check_result, site, messenger_messages RESTART IDENTITY CASCADE');
        static::ensureKernelShutdown();
    }

    protected static function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }
}
