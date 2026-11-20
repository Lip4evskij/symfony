<?php

namespace App\Repository;

use App\Dto\SiteUptime;
use App\Entity\CheckResult;
use App\Entity\Site;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CheckResult>
 */
class CheckResultRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CheckResult::class);
    }

    /**
     * Uptime per site for checks made at or after $since. Sites without checks are included with zeros.
     *
     * @return list<SiteUptime>
     */
    public function uptimeSince(\DateTimeImmutable $since): array
    {
        $rows = $this->getEntityManager()->createQueryBuilder()
            ->select('s.id, s.name, s.url')
            ->addSelect('COUNT(c.id) AS checks')
            ->addSelect('COALESCE(SUM(CASE WHEN c.up = true THEN 1 ELSE 0 END), 0) AS upChecks')
            ->addSelect('AVG(c.responseTimeMs) AS avgResponseMs')
            ->from(Site::class, 's')
            ->leftJoin(CheckResult::class, 'c', 'WITH', 'c.site = s AND c.checkedAt >= :since')
            ->groupBy('s.id')
            ->orderBy('s.id')
            ->setParameter('since', $since, Types::DATETIME_IMMUTABLE)
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row) => new SiteUptime(
            (int) $row['id'],
            $row['name'],
            $row['url'],
            (int) $row['checks'],
            (int) $row['upChecks'],
            null === $row['avgResponseMs'] ? null : (int) round((float) $row['avgResponseMs']),
        ), $rows);
    }

    /**
     * Deletes checks older than $before in batches, so a large cleanup doesn't hold one long transaction.
     *
     * @return int number of deleted rows
     */
    public function deleteOlderThan(\DateTimeImmutable $before, int $batchSize = 10_000): int
    {
        $connection = $this->getEntityManager()->getConnection();
        $total = 0;

        do {
            $deleted = (int) $connection->executeStatement(
                'DELETE FROM check_result WHERE id IN (SELECT id FROM check_result WHERE checked_at < :before LIMIT :limit)',
                ['before' => $before, 'limit' => $batchSize],
                ['before' => Types::DATETIME_IMMUTABLE, 'limit' => Types::INTEGER],
            );
            $total += $deleted;
        } while ($deleted === $batchSize);

        return $total;
    }
}
