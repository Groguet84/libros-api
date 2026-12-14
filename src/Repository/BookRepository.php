<?php

namespace App\Repository;

use App\Dto\BookListQuery;
use App\Dto\BookSort;
use App\Entity\Book;
use App\Pagination\Page;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Book>
 */
class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    /**
     * @return Page<Book>
     */
    public function findPage(BookListQuery $query): Page
    {
        $queryBuilder = $this->createQueryBuilder('b');

        $search = trim($query->q ?? '');
        if ('' !== $search) {
            $queryBuilder
                ->where('b.title LIKE :search OR b.author LIKE :search')
                ->setParameter('search', '%'.addcslashes($search, '%_\\').'%');
        }

        if (BookSort::Rating === $query->sort) {
            $queryBuilder
                ->addSelect('CASE WHEN b.ratingsCount >= :minVotes THEN 0 ELSE 1 END AS HIDDEN belowMinVotes')
                ->setParameter('minVotes', $query->minVotes)
                ->orderBy('belowMinVotes', 'ASC')
                ->addOrderBy('b.averageRating', 'DESC')
                ->addOrderBy('b.ratingsCount', 'DESC');
        } else {
            $queryBuilder->orderBy('b.createdAt', 'DESC');
        }
        $queryBuilder->addOrderBy('b.id', 'DESC');

        return Page::fromQueryBuilder($queryBuilder, $query->page, $query->limit);
    }

    /**
     * @return list<Book> ordered by id
     */
    public function findFromId(?int $fromId): array
    {
        $queryBuilder = $this->createQueryBuilder('b')->orderBy('b.id', 'ASC');
        if (null !== $fromId) {
            $queryBuilder->where('b.id >= :fromId')->setParameter('fromId', $fromId);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findOneByWorkKeyOrIsbn(?string $workKey, ?string $isbn13): ?Book
    {
        if (null === $workKey && null === $isbn13) {
            return null;
        }

        return $this->createQueryBuilder('b')
            ->where('b.workKey = :workKey OR b.isbn13 = :isbn13')
            ->setParameter('workKey', $workKey)
            ->setParameter('isbn13', $isbn13)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @param list<string> $workKeys
     *
     * @return array<string, int> book ids, indexed by work key
     */
    public function findIdsByWorkKeys(array $workKeys): array
    {
        if ([] === $workKeys) {
            return [];
        }

        $rows = $this->createQueryBuilder('b')
            ->select('b.workKey', 'b.id')
            ->where('b.workKey IN (:workKeys)')
            ->setParameter('workKeys', $workKeys)
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'id', 'workKey');
    }
}
