<?php

namespace EmberNet\Core\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use EmberNet\Core\Entity\SensorNote;
use EmberNet\Core\Exception\PersistensException;

/**
 * @extends ServiceEntityRepository<SensorNote>
 */
class SensorNoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SensorNote::class);
    }

    public function findBySensorIdentifier(string $identifier, int $limit = 10): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.sensor_identifier = :identifier')
            ->setParameter('identifier', $identifier)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function save(SensorNote $data, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->persist($data);

        if($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistensException('Failed to persist \'SensorNote\' data!', 0, $e);
            }
        }
    }

    //    /**
    //     * @return SensorNote[] Returns an array of SensorNote objects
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

    //    public function findOneBySomeField($value): ?SensorNote
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
