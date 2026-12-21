<?php

namespace EmberNet\Core\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use EmberNet\Core\Entity\MasterAiConversation;
use EmberNet\Core\Exception\PersistensException;

/**
 * @extends ServiceEntityRepository<MasterAiConversation>
 */
class MasterAiConversationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MasterAiConversation::class);
    }

    public function findAllOrdered(string $orderBy = 'DESC', int $limit = 50): array
    {
        return $this->createQueryBuilder('m')
                ->orderBy('m.created_at', $orderBy)
                ->setMaxResults($limit)
                ->getQuery()
                ->getResult();
    }

    public function countAll(): int
    {
        return $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function save(MasterAiConversation $data, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->persist($data);

        if($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistensException('Failed to persist \'MasterAiConversation\' data!', 0, $e);
            }
        }
    }


    public function remove(MasterAiConversation $data, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->remove($data);

        if($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistensException("Failed to remove conversation entity!", 0, $e);
            }
        }
    }

    //    /**
    //     * @return AiConversations[] Returns an array of AiConversations objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('a')
    //            ->andWhere('a.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('a.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?AiConversations
    //    {
    //        return $this->createQueryBuilder('a')
    //            ->andWhere('a.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
