<?php

namespace App\Repository;

use App\Entity\Book;
use App\Entity\Review;
use App\Entity\User;
use App\Pagination\Page;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Review>
 */
class ReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Review::class);
    }

    /**
     * @return Page<Review>
     */
    public function findPageForBook(Book $book, int $page, int $limit): Page
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->addSelect('u')
            ->join('r.user', 'u')
            ->where('r.book = :book')
            ->setParameter('book', $book)
            ->orderBy('r.createdAt', 'DESC')
            ->addOrderBy('r.id', 'DESC');

        return Page::fromQueryBuilder($queryBuilder, $page, $limit);
    }

    public function findOneByUserAndBook(User $user, Book $book): ?Review
    {
        return $this->findOneBy(['user' => $user, 'book' => $book]);
    }

    /**
     * @return array{average: ?float, count: int}
     */
    public function getRatingStats(Book $book): array
    {
        $row = $this->createQueryBuilder('r')
            ->select('AVG(r.rating) AS average', 'COUNT(r.id) AS count')
            ->where('r.book = :book')
            ->setParameter('book', $book)
            ->getQuery()
            ->getSingleResult();

        return [
            'average' => null === $row['average'] ? null : (float) $row['average'],
            'count' => (int) $row['count'],
        ];
    }
}
