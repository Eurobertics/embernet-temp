<?php

declare(strict_types=1);

namespace EmberNet\Auth\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use EmberNet\Auth\Entity\RevokedToken;
use EmberNet\Auth\Exception\PersistenceException;

/**
 * @extends ServiceEntityRepository<RevokedToken>
 */
class RevokedTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RevokedToken::class);
    }

    public function save(RevokedToken $token, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->persist($token);

        if ($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistenceException('Failed to persist RevokedToken entity!', 0, $e);
            }
        }
    }

    public function remove(RevokedToken $token, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->remove($token);

        if ($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistenceException('Failed to remove RevokedToken entity!', 0, $e);
            }
        }
    }

    public function deleteExpired(): int
    {
        return $this->createQueryBuilder('rt')
            ->delete()
            ->where('rt.expiresAt < :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->execute();
    }

    public function findByTokenHash(string $hash): ?RevokedToken
    {
        return $this->createQueryBuilder('rt')
            ->andWhere('rt.tokenHash = :hash')
            ->setParameter('hash', $hash)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
