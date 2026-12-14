<?php

namespace App\Controller;

use App\Book\BookImporter;
use App\Dto\BookListQuery;
use App\Dto\ImportBookRequest;
use App\Dto\Output\BookDetailOutput;
use App\Dto\Output\BookOutput;
use App\Dto\Output\PageOutput;
use App\Dto\Output\ReviewOutput;
use App\Entity\Book;
use App\OpenLibrary\Isbn;
use App\Repository\BookRepository;
use App\Repository\ReviewRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/books', format: 'json')]
final class BookController extends AbstractController
{
    public const REVIEWS_ON_DETAIL = 10;

    #[Route('', name: 'api_books_list', methods: ['GET'])]
    public function list(
        BookRepository $bookRepository,
        #[MapQueryString(validationFailedStatusCode: 422)] BookListQuery $query = new BookListQuery(),
    ): JsonResponse {
        return $this->json(PageOutput::fromPage($bookRepository->findPage($query), BookOutput::fromEntity(...)));
    }

    /**
     * Creates the book from Open Library, or returns the existing one with a 200 status.
     */
    #[Route('', name: 'api_books_import', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function import(#[MapRequestPayload] ImportBookRequest $request, BookImporter $importer): JsonResponse
    {
        $result = null !== $request->workKey
            ? $importer->importByWorkKey($request->workKey)
            : $importer->importByIsbn(Isbn::toIsbn13($request->isbn));

        return $this->json(
            BookOutput::fromEntity($result->book),
            $result->created ? 201 : 200,
            $result->created ? ['Location' => $this->generateUrl('api_books_show', ['id' => $result->book->getId()])] : [],
        );
    }

    #[Route('/{id<\d+>}', name: 'api_books_show', methods: ['GET'])]
    public function show(Book $book, ReviewRepository $reviewRepository): JsonResponse
    {
        $reviews = $reviewRepository->findPageForBook($book, 1, self::REVIEWS_ON_DETAIL);

        return $this->json(BookDetailOutput::fromEntity($book, PageOutput::fromPage($reviews, ReviewOutput::fromEntity(...))));
    }
}
