<?php

namespace App\Tests\Command;

use App\Entity\Book;
use App\Tests\GoogleBooks\GoogleBooksMockResponseFactory;
use App\Tests\OpenLibrary\OpenLibraryMockResponseFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class RefreshSynopsisCommandTest extends KernelTestCase
{
    private const GOOGLE_SYNOPSIS_START = 'En la Comarca';

    private Book $spanishEdition;
    private Book $workWithASpanishEdition;
    private Book $notInGoogleBooks;
    private Book $withoutIsbn;

    protected function setUp(): void
    {
        self::bootKernel();
        OpenLibraryMockResponseFactory::reset();
        GoogleBooksMockResponseFactory::reset();

        $this->spanishEdition = $this->createBook('OL1001W', '9788445071403');
        // Open Library gives the ISBN of a Spanish edition of this work.
        $this->workWithASpanishEdition = $this->createBook('OL27513W', null);
        $this->notInGoogleBooks = $this->createBook('OL1002W', '9780261103573');
        // Open Library knows no edition of this work.
        $this->withoutIsbn = $this->createBook('OL1003W', null);
    }

    public function testUpdateTheSynopsisFromGoogleBooks(): void
    {
        $tester = $this->execute([]);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('2 updated, 0 unchanged, 1 not in Google Books, 1 without ISBN.', $tester->getDisplay());
        self::assertStringStartsWith(self::GOOGLE_SYNOPSIS_START, $this->synopsisOf($this->spanishEdition));
        self::assertStringStartsWith(self::GOOGLE_SYNOPSIS_START, $this->synopsisOf($this->workWithASpanishEdition));
        self::assertSame('English synopsis.', $this->synopsisOf($this->notInGoogleBooks));
        self::assertSame('English synopsis.', $this->synopsisOf($this->withoutIsbn));
        self::assertNull($this->find($this->workWithASpanishEdition)->getIsbn13(), 'The ISBN of the Spanish edition is not saved.');
    }

    public function testASecondRunChangesNothing(): void
    {
        $this->execute([]);

        $tester = $this->execute([]);

        self::assertStringContainsString('0 updated, 2 unchanged, 1 not in Google Books, 1 without ISBN.', $tester->getDisplay());
    }

    public function testDryRunSavesNothing(): void
    {
        $tester = $this->execute(['--dry-run' => true]);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('2 to update, 0 unchanged, 1 not in Google Books, 1 without ISBN.', $tester->getDisplay());
        self::assertSame('English synopsis.', $this->synopsisOf($this->spanishEdition));
        self::assertSame('English synopsis.', $this->synopsisOf($this->workWithASpanishEdition));
    }

    public function testOneBook(): void
    {
        $tester = $this->execute(['--book' => $this->spanishEdition->getId()]);

        $tester->assertCommandIsSuccessful();
        self::assertSame(['9788445071403'], GoogleBooksMockResponseFactory::$requests);
        self::assertSame('English synopsis.', $this->synopsisOf($this->workWithASpanishEdition));
    }

    public function testStopWhenGoogleBooksIsUnavailable(): void
    {
        GoogleBooksMockResponseFactory::$quotaExceeded = true;

        $tester = $this->execute([]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertSame(['9788445071403'], GoogleBooksMockResponseFactory::$requests, 'The command stops at the first error.');
        self::assertStringContainsString('--from-id='.$this->spanishEdition->getId(), $tester->getDisplay());
    }

    public function testResumeFromABook(): void
    {
        $tester = $this->execute(['--from-id' => $this->workWithASpanishEdition->getId()]);

        $tester->assertCommandIsSuccessful();
        self::assertSame('English synopsis.', $this->synopsisOf($this->spanishEdition));
        self::assertStringStartsWith(self::GOOGLE_SYNOPSIS_START, $this->synopsisOf($this->workWithASpanishEdition));
    }

    /**
     * @param array<string, mixed> $input
     */
    private function execute(array $input): CommandTester
    {
        $tester = new CommandTester((new Application(self::$kernel))->find('app:books:refresh-synopsis'));
        $tester->execute($input);

        return $tester;
    }

    private function createBook(string $workKey, ?string $isbn13): Book
    {
        $book = new Book($workKey, 'A book', null, $isbn13, null, null, null, null, 'English synopsis.', Clock::get()->now());
        $this->entityManager()->persist($book);
        $this->entityManager()->flush();

        return $book;
    }

    private function find(Book $book): Book
    {
        $this->entityManager()->clear();

        return $this->entityManager()->find(Book::class, $book->getId());
    }

    private function synopsisOf(Book $book): ?string
    {
        return $this->find($book)->getSynopsis();
    }

    private function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
