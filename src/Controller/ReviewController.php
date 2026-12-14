<?php

namespace App\Controller;

use App\Dto\CreateReviewRequest;
use App\Dto\Output\PageOutput;
use App\Dto\Output\ReviewOutput;
use App\Dto\ReviewListQuery;
use App\Dto\UpdateReviewRequest;
use App\Entity\Book;
use App\Entity\Review;
use App\Entity\User;
use App\Repository\ReviewRepository;
use App\Review\ReviewManager;
use App\Security\ReviewVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api', format: 'json')]
final class ReviewController extends AbstractController
{
    public function __construct(
        private readonly ReviewManager $reviewManager,
    ) {
    }

    #[Route('/books/{id<\d+>}/reviews', name: 'api_reviews_list', methods: ['GET'])]
    public function list(
        Book $book,
        ReviewRepository $reviewRepository,
        #[MapQueryString(validationFailedStatusCode: 422)] ReviewListQuery $query = new ReviewListQuery(),
    ): JsonResponse {
        $reviews = $reviewRepository->findPageForBook($book, $query->page, $query->limit);

        return $this->json(PageOutput::fromPage($reviews, ReviewOutput::fromEntity(...)));
    }

    #[Route('/books/{id<\d+>}/reviews', name: 'api_reviews_create', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function create(Book $book, #[MapRequestPayload] CreateReviewRequest $request, #[CurrentUser] User $user): JsonResponse
    {
        $review = $this->reviewManager->create($user, $book, $request->rating, trim($request->body));

        return $this->json(ReviewOutput::fromEntity($review), 201);
    }

    #[Route('/reviews/{id<\d+>}', name: 'api_reviews_update', methods: ['PATCH'])]
    #[IsGranted(ReviewVoter::MANAGE, subject: 'review')]
    public function update(Review $review, #[MapRequestPayload] UpdateReviewRequest $request): JsonResponse
    {
        $this->reviewManager->update($review, $request->rating, null === $request->body ? null : trim($request->body));

        return $this->json(ReviewOutput::fromEntity($review));
    }

    #[Route('/reviews/{id<\d+>}', name: 'api_reviews_delete', methods: ['DELETE'])]
    #[IsGranted(ReviewVoter::MANAGE, subject: 'review')]
    public function delete(Review $review): Response
    {
        $this->reviewManager->delete($review);

        return new Response(status: 204);
    }
}
