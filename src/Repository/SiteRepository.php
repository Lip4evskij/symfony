<?php

namespace App\Repository;

use App\Entity\Site;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Site>
 */
class SiteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Site::class);
    }

    /**
     * @return list<int>
     */
    public function findActiveIds(): array
    {
        return array_map(
            intval(...),
            $this->createQueryBuilder('s')
                ->select('s.id')
                ->where('s.isActive = true')
                ->orderBy('s.id')
                ->getQuery()
                ->getSingleColumnResult(),
        );
    }
}
