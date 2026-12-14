<?php

namespace App\Book;

use App\Entity\Book;
use App\OpenLibrary\BookData;
use App\OpenLibrary\BookNotFoundException;
use App\OpenLibrary\OpenLibraryClient;
use App\OpenLibrary\OpenLibraryUnavailableException;
use App\Repository\BookRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

/**
 * Creates a book from Open Library, or returns the existing one.
 * A book is the same when it has the same Open Library work, or the same ISBN.
 */
final class BookImporter
{
    public function __construct(
        private readonly BookRepository $bookRepository,
        private readonly OpenLibraryClient $openLibrary,
        private readonly EntityManagerInterface $entityManager,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * @throws BookNotFoundException
     * @throws OpenLibraryUnavailableException
     */
    public function importByWorkKey(string $workKey): ImportResult
    {
        if ($book = $this->bookRepository->findOneByWorkKeyOrIsbn($workKey, null)) {
            return new ImportResult($book, false);
        }

        return $this->create($this->openLibrary->fetchBook($workKey));
    }

    /**
     * @param string $isbn13 a valid ISBN-13, see Isbn::toIsbn13()
     *
     * @throws BookNotFoundException
     * @throws OpenLibraryUnavailableException
     */
    public function importByIsbn(string $isbn13): ImportResult
    {
        if ($book = $this->bookRepository->findOneByWorkKeyOrIsbn(null, $isbn13)) {
            return new ImportResult($book, false);
        }

        $edition = $this->openLibrary->fetchEdition($isbn13);

        // Another edition of the same work can already be in the database.
        if ($book = $this->bookRepository->findOneByWorkKeyOrIsbn($edition->workKey, null)) {
            return new ImportResult($book, false);
        }

        return $this->create($this->openLibrary->fetchBook($edition->workKey, $edition));
    }

    private function create(BookData $data): ImportResult
    {
        $book = new Book(
            $data->workKey,
            $data->title,
            $data->author,
            $data->isbn13,
            $data->coverUrl,
            $data->publisher,
            $data->publishedYear,
            $data->pageCount,
            $data->synopsis,
            $this->clock->now(),
        );

        $this->entityManager->persist($book);
        $this->entityManager->flush();

        return new ImportResult($book, true);
    }
}
