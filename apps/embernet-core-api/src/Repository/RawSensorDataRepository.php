<?php

namespace EmberNet\Core\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use EmberNet\Core\Entity\RawSensorData;
use EmberNet\Core\Exception\PersistensException;

/**
 * @extends ServiceEntityRepository<RawSensorData>
 */
class RawSensorDataRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RawSensorData::class);
    }

    /**
    * @return RawSensorData[] Returns an array of RawSensorData objects
    */
    public function findAll(int $limit = 500): array
    {
        return $this->createQueryBuilder('r')
            ->orderBy('r.created_at', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
    * @return RawSensorData[] Returns an array of RawSensorData objects
    */
    public function findByIdentifier(string $identifier, int $limit = 500): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.sensor_identifier = :identifier')
            ->orderBy('r.created_at', 'DESC')
            ->setParameter('identifier', $identifier)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function save(RawSensorData $data, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->persist($data);

        if($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistensException('Failed to persist raw data!', 0, $e);
            }
        }
    }

    //    /**
    //     * @return RawSensorData[] Returns an array of RawSensorData objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('r.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?RawSensorData
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
