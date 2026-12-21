<?php

declare(strict_types=1);

namespace EmberNet\Auth\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use EmberNet\Auth\Entity\RefreshToken;
use EmberNet\Auth\Exception\PersistenceException;

/**
 * @extends ServiceEntityRepository<RefreshToken>
 */
class RefreshTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RefreshToken::class);
    }

    public function save(RefreshToken $token, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->persist($token);

        if ($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistenceException('Failed to persist RefreshToken entity!', 0, $e);
            }
        }
    }

    public function remove(RefreshToken $token, bool $flush = true): void
    {
        $em = $this->getEntityManager();
        $em->remove($token);

        if ($flush) {
            try {
                $em->flush();
            } catch (\Throwable $e) {
                throw new PersistenceException('Failed to remove RefreshToken entity!', 0, $e);
            }
        }
    }

    public function deleteExpiredOrRevoked(): int
    {
        return $this->createQueryBuilder('rt')
            ->delete()
            ->where('rt.revokedAt IS NOT NULL')
            ->orWhere('rt.expiresAt < :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->execute();
    }

    public function findByTokenHash(string $hash): ?RefreshToken
    {
        return $this->createQueryBuilder('rt')
            ->andWhere('rt.token = :hash')
            ->setParameter('hash', $hash)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
