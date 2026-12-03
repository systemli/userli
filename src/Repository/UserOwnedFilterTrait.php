<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Domain;
use Doctrine\ORM\QueryBuilder;

/**
 * Admin list filters for entities that belong to a user and have no domain column.
 *
 * The inner join on users lets the domain_filter scope domain admins.
 */
trait UserOwnedFilterTrait
{
    public function countByFilters(string $search = '', ?Domain $domain = null): int
    {
        $qb = $this->createQueryBuilder('e')
            ->select('COUNT(e.id)');

        $this->applyUserFilters($qb, $search, $domain);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return object[]
     */
    public function findPaginatedByFilters(string $search = '', ?Domain $domain = null, int $limit = 20, int $offset = 0): array
    {
        $qb = $this->createQueryBuilder('e')
            ->addSelect('u')
            ->orderBy('e.id', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        $this->applyUserFilters($qb, $search, $domain);

        return $qb->getQuery()->getResult();
    }

    /**
     * Hook for additional conditions on the entity, which has the alias "e".
     */
    protected function applyAdditionalFilters(QueryBuilder $qb): void
    {
    }

    private function applyUserFilters(QueryBuilder $qb, string $search, ?Domain $domain): void
    {
        $qb->innerJoin('e.user', 'u');

        if ('' !== $search) {
            $qb->andWhere('u.email LIKE :search')
                ->setParameter('search', '%'.$search.'%');
        }

        if (null !== $domain) {
            $qb->andWhere('u.domain = :domain')
                ->setParameter('domain', $domain);
        }

        $this->applyAdditionalFilters($qb);
    }
}
