<?php

namespace EmberNet\Core\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use EmberNet\Core\Entity\SensorDataPoint;
use EmberNet\Core\Exception\PersistensException;

/**
 * @extends ServiceEntityRepository<SensorDataPoint>
 */
class SensorDataPointRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SensorDataPoint::class);
    }

    public function save(SensorDataPoint $data, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->persist($data);

        if($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistensException('Failed to persist \'SensorDataPoint\' data!', 0, $e);
            }
        }
    }

    public function markAsAnalysed(
        string $sensor_identifer,
        \DateTimeImmutable $periodFrom,
        \DateTimeImmutable $periodTo
    ): void
    {
        $this->createQueryBuilder('sdp')
        ->update()
        ->set('sdp.ai_analysed_at', ':analysedAt')
        ->where('sdp.sensor_identifier = :sensor_identifier')
        ->andWhere('sdp.measured_at >= :from')
        ->andWhere('sdp.measured_at <= :to')
        ->andWhere('sdp.ai_analysed_at IS NULL')
        ->setParameter('sensor_identifier', $sensor_identifer)
        ->setParameter('from', $periodFrom)
        ->setParameter('to', $periodTo)
        ->setParameter('analysedAt', $periodTo)
        ->getQuery()
        ->execute();
    }

    public function countUnanalysed(string $sensorIdentifier): int
    {
        return $this->count([
            'sensor_identifier' => $sensorIdentifier,
            'ai_analysed_at' => null,
        ]);
    }

    //    /**
    //     * @return SensorDataPoint[] Returns an array of SensorDataPoint objects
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

    //    public function findOneBySomeField($value): ?SensorDataPoint
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
