<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Domain;
use App\Entity\User;
use App\Entity\WebauthnCredential;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WebauthnCredential>
 */
final class WebauthnCredentialRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WebauthnCredential::class);
    }

    /**
     * @return WebauthnCredential[]
     */
    public function findByUser(User $user): array
    {
        return $this->findBy(['user' => $user], ['creationTime' => 'ASC']);
    }

    public function findOneByCredentialId(string $credentialId): ?WebauthnCredential
    {
        return $this->findOneBy(['credentialIdHash' => WebauthnCredential::hashCredentialId($credentialId)]);
    }

    public function countByFilters(string $search = '', ?Domain $domain = null): int
    {
        $qb = $this->createQueryBuilder('w')
            ->select('COUNT(w.id)');

        $this->applyFilters($qb, $search, $domain);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return array<WebauthnCredential>
     */
    public function findPaginatedByFilters(string $search = '', ?Domain $domain = null, int $limit = 20, int $offset = 0): array
    {
        $qb = $this->createQueryBuilder('w')
            ->addSelect('u')
            ->orderBy('w.id', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        $this->applyFilters($qb, $search, $domain);

        return $qb->getQuery()->getResult();
    }

    // The inner join on users lets the domain_filter scope domain admins, as webauthn_credentials has no domain column.
    private function applyFilters(QueryBuilder $qb, string $search, ?Domain $domain): void
    {
        $qb->innerJoin('w.user', 'u');

        if ('' !== $search) {
            $qb->andWhere('u.email LIKE :search')
                ->setParameter('search', '%'.$search.'%');
        }

        if (null !== $domain) {
            $qb->andWhere('u.domain = :domain')
                ->setParameter('domain', $domain);
        }
    }
}
