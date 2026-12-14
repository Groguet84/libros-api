<?php

namespace App\Command;

use App\Entity\Book;
use App\GoogleBooks\GoogleBooksClient;
use App\GoogleBooks\GoogleBooksUnavailableException;
use App\OpenLibrary\BookNotFoundException;
use App\OpenLibrary\OpenLibraryClient;
use App\OpenLibrary\OpenLibraryUnavailableException;
use App\Repository\BookRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:books:refresh-synopsis',
    description: 'Replace the synopsis of the saved books with the one from Google Books, when Google Books has one',
)]
final class RefreshSynopsisCommand
{
    public function __construct(
        private readonly BookRepository $bookRepository,
        private readonly OpenLibraryClient $openLibrary,
        private readonly GoogleBooksClient $googleBooks,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option('Show what would change, without saving anything')]
        bool $dryRun = false,
        #[Option('Process only the book with this id')]
        ?int $book = null,
        #[Option('Start at the book with this id, to continue after an error')]
        ?int $fromId = null,
    ): int {
        if (!$this->googleBooks->isConfigured()) {
            $io->error('Set GOOGLE_BOOKS_API_KEY in .env.local first.');

            return Command::FAILURE;
        }

        $books = null !== $book
            ? array_filter([$this->bookRepository->find($book)])
            : $this->bookRepository->findFromId($fromId);

        $updated = $unchanged = $notFound = $withoutIsbn = 0;

        foreach ($books as $current) {
            try {
                $isbn = $this->isbnFor($current);
                $synopsis = null === $isbn ? null : $this->googleBooks->findDescription($isbn);
            } catch (GoogleBooksUnavailableException|OpenLibraryUnavailableException $e) {
                $io->error([
                    $e->getMessage(),
                    \sprintf('The books before #%d are processed. Run the command again with --from-id=%d to continue.', $current->getId(), $current->getId()),
                ]);

                return Command::FAILURE;
            }

            if (null === $isbn) {
                ++$withoutIsbn;
                $result = 'no ISBN';
            } elseif (null === $synopsis) {
                ++$notFound;
                $result = 'not in Google Books';
            } elseif ($synopsis === $current->getSynopsis()) {
                ++$unchanged;
                $result = 'unchanged';
            } else {
                ++$updated;
                $result = $dryRun ? 'to update' : 'updated';
                if (!$dryRun) {
                    $current->updateSynopsis($synopsis);
                    $this->entityManager->flush();
                }
            }

            if ($io->isVerbose()) {
                $io->writeln(\sprintf('#%d %s: %s', $current->getId(), $current->getTitle(), $result));
            }
        }

        $io->success(\sprintf(
            '%d %s, %d unchanged, %d not in Google Books, %d without ISBN.',
            $updated,
            $dryRun ? 'to update' : 'updated',
            $unchanged,
            $notFound,
            $withoutIsbn,
        ));

        return Command::SUCCESS;
    }

    /**
     * A book imported by work key has no ISBN: the ISBN of a Spanish edition of the work gives a synopsis in Spanish.
     */
    private function isbnFor(Book $book): ?string
    {
        if (null !== $book->getIsbn13()) {
            return $book->getIsbn13();
        }

        try {
            return $this->openLibrary->findSpanishEditionIsbn($book->getWorkKey());
        } catch (BookNotFoundException) {
            return null;
        }
    }
}
