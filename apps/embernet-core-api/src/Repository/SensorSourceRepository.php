<?php

namespace EmberNet\Core\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use EmberNet\Core\Entity\SensorSource;
use EmberNet\Core\Exception\PersistensException;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<SensorSource>
 */
class SensorSourceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SensorSource::class);
    }

    /** @return SensorSource[] */
    public function findAll(): array
    {
        return $this->createQueryBuilder('s')
            ->orderBy('s.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByUuid(Uuid $uuid): ?SensorSource
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.id = :id')
            ->setParameter('id', $uuid, UuidType::NAME)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** @return SensorSource[] */
    public function findDueTo($limit = 50): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.enabled = :enabled')
            ->andWhere('s.next_run_at IS NULL OR s.next_run_at <= :now')
            ->setParameter('enabled', true)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('s.next_run_at', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findByLocation(string $location): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.location = :location')
            ->setParameter('location', $location)
            ->getQuery()
            ->getResult();
    }

    public function save(SensorSource $sensorSource, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->persist($sensorSource);

        if($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistensException("Failed to persist SensorSource entity!", 0, $e);
            }
        }
    }

    public function remove(SensorSource $sensorSource, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->remove($sensorSource);

        if($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistensException("Failed to persist SensorSource entity!", 0, $e);
            }
        }
    }

    //    /**
    //     * @return SensorSource[] Returns an array of SensorSource objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('s.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?SensorSource
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
