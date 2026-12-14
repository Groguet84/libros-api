<?php

namespace App\Tests\Functional;

use App\Entity\Book;
use App\Entity\Review;
use App\Entity\User;
use App\Review\ReviewManager;
use App\Tests\GoogleBooks\GoogleBooksMockResponseFactory;
use App\Tests\OpenLibrary\OpenLibraryMockResponseFactory;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * The kernel reboots before each request, so the entities that a test creates are detached after a request.
 * Read them again with find() to see the changes.
 */
abstract class ApiTestCase extends WebTestCase
{
    use ClockSensitiveTrait;

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        OpenLibraryMockResponseFactory::reset();
        GoogleBooksMockResponseFactory::reset();
    }

    /**
     * @param array<mixed>|null $json
     *
     * @return array<mixed>|null the decoded response body
     */
    protected function request(string $method, string $uri, ?array $json = null, ?User $as = null): ?array
    {
        $server = ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'];
        if (null !== $as) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.static::getContainer()->get(JWTTokenManagerInterface::class)->create($as);
        }

        $this->client->request($method, $uri, server: $server, content: null === $json ? null : json_encode($json, \JSON_THROW_ON_ERROR));

        $content = $this->client->getResponse()->getContent();

        return '' === $content ? null : json_decode($content, true, flags: \JSON_THROW_ON_ERROR);
    }

    protected function entityManager(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    protected function createUser(string $email = 'ana@example.com', string $password = 'secret-password', string $displayName = 'Ana'): User
    {
        $user = new User($email, $displayName, Clock::get()->now());
        $user->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, $password));

        $this->entityManager()->persist($user);
        $this->entityManager()->flush();

        return $user;
    }

    protected function createBook(string $title, ?string $author = null, ?string $workKey = null): Book
    {
        static $sequence = 1000;

        $book = new Book(
            $workKey ?? 'OL'.++$sequence.'W',
            $title,
            $author,
            null,
            null,
            null,
            null,
            null,
            null,
            Clock::get()->now(),
        );

        $this->entityManager()->persist($book);
        $this->entityManager()->flush();

        return $book;
    }

    protected function createReview(User $user, Book $book, int $rating, string $body = 'A review.'): Review
    {
        return static::getContainer()->get(ReviewManager::class)->create($user, $book, $rating, $body);
    }

    /**
     * @param array<mixed> $response a problem details response
     *
     * @return list<string> the property paths of the violations
     */
    protected static function violationPaths(array $response): array
    {
        return array_column($response['violations'] ?? [], 'propertyPath');
    }
}
