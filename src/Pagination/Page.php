<?php

namespace App\Pagination;

use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * @template T
 */
final readonly class Page
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        public array $items,
        public int $page,
        public int $limit,
        public int $total,
    ) {
    }

    /**
     * @return self<mixed>
     */
    public static function fromQueryBuilder(QueryBuilder $queryBuilder, int $page, int $limit): self
    {
        $queryBuilder->setFirstResult(($page - 1) * $limit)->setMaxResults($limit);
        $paginator = new Paginator($queryBuilder, fetchJoinCollection: false);

        return new self(iterator_to_array($paginator, false), $page, $limit, \count($paginator));
    }

    public function getPages(): int
    {
        return max(1, (int) ceil($this->total / $this->limit));
    }
}
