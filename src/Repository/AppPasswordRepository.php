<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AppPassword;
use App\Entity\User;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AppPassword>
 */
final class AppPasswordRepository extends ServiceEntityRepository
{
    use UserOwnedFilterTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AppPassword::class);
    }

    /**
     * @return AppPassword[]
     */
    public function findByUser(User $user): array
    {
        return $this->findBy(['user' => $user, 'expiresAt' => null], ['creationTime' => 'DESC']);
    }

    public function findValidByHash(User $user, string $hash): ?AppPassword
    {
        return $this->createQueryBuilder('a')
            ->where('a.user = :user')
            ->andWhere('a.hash = :hash')
            ->andWhere('a.expiresAt IS NULL OR a.expiresAt > :now')
            ->setParameter('user', $user)
            ->setParameter('hash', $hash)
            ->setParameter('now', new DateTimeImmutable())
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Schedules the removal of the user's webmail credentials, like removeByUser().
     */
    public function removeWebmailCredentialsByUser(User $user): void
    {
        $credentials = $this->createQueryBuilder('a')
            ->where('a.user = :user')
            ->andWhere('a.expiresAt IS NOT NULL')
            ->setParameter('user', $user)
            ->getQuery()
            ->getResult();

        foreach ($credentials as $credential) {
            $this->getEntityManager()->remove($credential);
        }
    }

    public function deleteExpired(): int
    {
        return $this->createQueryBuilder('a')
            ->delete()
            ->where('a.expiresAt <= :now')
            ->setParameter('now', new DateTimeImmutable())
            ->getQuery()
            ->execute();
    }

    /**
     * Schedules the removal of all app passwords of the user, so it is flushed
     * together with the other changes to the user.
     */
    public function removeByUser(User $user): void
    {
        foreach ($this->findBy(['user' => $user]) as $appPassword) {
            $this->getEntityManager()->remove($appPassword);
        }
    }

    public function countUsers(): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(DISTINCT a.user)')
            ->where('a.expiresAt IS NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }

    protected function applyAdditionalFilters(QueryBuilder $qb): void
    {
        // Webmail credentials are internal and not listed
        $qb->andWhere('e.expiresAt IS NULL');
    }
}
