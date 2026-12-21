<?php

namespace EmberNet\Core\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use EmberNet\Core\Entity\EmberScheduledTask;
use EmberNet\Core\Exception\PersistensException;

/**
 * @extends ServiceEntityRepository<EmberScheduledTask>
 */
class EmberScheduledTaskRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EmberScheduledTask::class);
    }

    /** @return EmberScheduledTask[] */
    public function findAllTasks(?bool $active = null): array
    {
        $qb = $this->createQueryBuilder('t')
            ->orderBy('t.created_at', 'DESC');

        if ($active !== null) {
            $qb->andWhere('t.is_active = :active')
               ->setParameter('active', $active);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return EmberScheduledTask[] */
    public function findDue(): array
    {
        $now = new \DateTimeImmutable();

        return $this->createQueryBuilder('t')
            ->where('t.is_active = true')
            ->andWhere('t.next_run_at IS NULL OR t.next_run_at <= :now')
            ->setParameter('now', $now)
            ->getQuery()
            ->getResult();
    }

    public function save(EmberScheduledTask $task, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->persist($task);

        if ($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistensException('Failed to persist \'EmberScheduledTask\' data!', 0, $e);
            }
        }
    }

    public function remove(EmberScheduledTask $task, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->remove($task);

        if ($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistensException('Failed to remove \'EmberScheduledTask\' entity!', 0, $e);
            }
        }
    }
}
