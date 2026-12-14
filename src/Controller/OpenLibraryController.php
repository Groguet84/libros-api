<?php

namespace App\Controller;

use App\Dto\Output\OpenLibraryResultOutput;
use App\OpenLibrary\OpenLibraryClient;
use App\OpenLibrary\SearchResult;
use App\Repository\BookRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/openlibrary', format: 'json')]
#[IsGranted('ROLE_USER')]
final class OpenLibraryController extends AbstractController
{
    /**
     * Searches Open Library by title or ISBN, to find a book to import.
     */
    #[Route('/search', name: 'api_openlibrary_search', methods: ['GET'])]
    public function search(
        OpenLibraryClient $openLibrary,
        BookRepository $bookRepository,
        #[MapQueryParameter] string $q = '',
    ): JsonResponse {
        $q = trim($q);
        if (mb_strlen($q) < 2 || mb_strlen($q) > 200) {
            throw new UnprocessableEntityHttpException('The "q" parameter must have between 2 and 200 characters.');
        }

        $results = $openLibrary->search($q);
        $bookIds = $bookRepository->findIdsByWorkKeys(array_map(static fn (SearchResult $result) => $result->workKey, $results));

        return $this->json([
            'items' => array_map(
                static fn (SearchResult $result) => OpenLibraryResultOutput::fromSearchResult($result, $bookIds[$result->workKey] ?? null),
                $results,
            ),
        ]);
    }
}
