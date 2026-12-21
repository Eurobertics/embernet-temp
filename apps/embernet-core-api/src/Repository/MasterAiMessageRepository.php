<?php

namespace EmberNet\Core\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Mapping\OrderBy;
use Doctrine\Persistence\ManagerRegistry;
use EmberNet\Core\Entity\MasterAiMessage;
use EmberNet\Core\Exception\PersistensException;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<MasterAiMessage>
 */
class MasterAiMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MasterAiMessage::class);
    }

    public function findByConversationId(Uuid $uuid, int $limit = 20): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.master_ai_conversation = :id')
            ->setParameter('id', $uuid, UuidType::NAME)
            ->orderBy('m.created_at', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getTokenStats(): array
    {
        $result = $this->createQueryBuilder('m')
            ->select(
                'SUM(m.input_tokens) as input',
                'SUM(m.output_tokens) as output',
                'SUM(m.total_tokens) as total',
                'SUM(m.cached_tokens) as cached',
                'SUM(m.reasoning_tokens) as reasoning'
            )
            ->andWhere('m.role = :role')
            ->setParameter('role', 'assistant')
            ->getQuery()
            ->getSingleResult();

        return [
            'input'     => (int) $result['input'],
            'output'    => (int) $result['output'],
            'total'     => (int) $result['total'],
            'cached'    => (int) $result['cached'],
            'reasoning' => (int) $result['reasoning'],
        ];
    }

    public function save(MasterAiMessage $data, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->persist($data);

        if($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistensException('Failed to persist \'MasterAiMessage\' data!', 0, $e);
            }
        }
    }

    //    /**
    //     * @return MasterAiMessages[] Returns an array of MasterAiMessages objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('m')
    //            ->andWhere('m.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('m.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?MasterAiMessages
    //    {
    //        return $this->createQueryBuilder('m')
    //            ->andWhere('m.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
