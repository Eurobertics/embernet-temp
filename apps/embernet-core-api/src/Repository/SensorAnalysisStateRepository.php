<?php

namespace EmberNet\Core\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use EmberNet\Core\Entity\SensorAnalysisState;
use EmberNet\Core\Exception\PersistensException;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<SensorAnalysisState>
 */
class SensorAnalysisStateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SensorAnalysisState::class);
    }

    public function findByDueTo(?int $limit): array
    {
        $queryBuilder = $this->createQueryBuilder('s')
            ->andWhere('s.next_analyses_due_at <= :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('s.next_analyses_due_at', 'ASC');

        if($limit !== null) {
            $queryBuilder->setMaxResults($limit);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findBySensorIdentifier(string $sensor_identifier): ?SensorAnalysisState
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.sensor_identifier = :identifier')
            ->setParameter('identifier', $sensor_identifier)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function save(SensorAnalysisState $data, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->persist($data);

        if($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistensException('Failed to persist \'SensorAnalysisState\' data!', 0, $e);
            }
        }
    }

    public function remove(SensorAnalysisState $sensorState, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->remove($sensorState);

        if($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistensException("Failed to persist SensorSource entity!", 0, $e);
            }
        }
    }

    //    /**
    //     * @return SensorAnalysisState[] Returns an array of SensorAnalysisState objects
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

    //    public function findOneBySomeField($value): ?SensorAnalysisState
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
