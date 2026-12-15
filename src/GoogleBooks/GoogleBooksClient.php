<?php

namespace App\GoogleBooks;

use App\OpenLibrary\Isbn;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Reads book descriptions from the Google Books API: https://developers.google.com/books/docs/v1/using.
 * Google Books describes each edition, so a Spanish edition has a description in Spanish.
 */
final class GoogleBooksClient
{
    public function __construct(
        #[Target('google_books.client')]
        private readonly HttpClientInterface $googleBooksClient,
        /** Without a key, Google Books uses a quota shared by all anonymous clients, which is usually exceeded. */
        #[Autowire(env: 'GOOGLE_BOOKS_API_KEY')]
        private readonly string $apiKey,
    ) {
    }

    public function isConfigured(): bool
    {
        return '' !== $this->apiKey;
    }

    /**
     * Returns the description of the edition with this ISBN, as plain text.
     * Returns null when Google Books has no description in Spanish, and when no API key is configured.
     *
     * @throws GoogleBooksUnavailableException
     */
    public function findDescription(string $isbn13): ?string
    {
        if (!$this->isConfigured()) {
            return null;
        }

        try {
            $response = $this->googleBooksClient->request('GET', '/books/v1/volumes', [
                'query' => ['q' => 'isbn:'.$isbn13, 'key' => $this->apiKey],
            ]);
            $data = $response->toArray(false);
            $status = $response->getStatusCode();
        } catch (ExceptionInterface $e) {
            throw new GoogleBooksUnavailableException('Google Books cannot be reached.', previous: $e);
        }

        if (200 !== $status) {
            throw new GoogleBooksUnavailableException(\sprintf('Google Books returned the status %d: %s', $status, $data['error']['message'] ?? 'no message'));
        }

        foreach ($data['items'] ?? [] as $item) {
            $volume = $item['volumeInfo'] ?? [];
            // Open Library marks some editions in other languages as Spanish, and the synopsis of Open Library is better than
            // a synopsis in English.
            if (!self::hasIsbn($volume, $isbn13) || 'es' !== ($volume['language'] ?? null) || !\is_string($volume['description'] ?? null)) {
                continue;
            }

            $description = self::toText($volume['description']);
            if ('' !== $description) {
                return $description;
            }
        }

        return null;
    }

    /**
     * The search by ISBN can also return other editions.
     *
     * @param array<string, mixed> $volume
     */
    private static function hasIsbn(array $volume, string $isbn13): bool
    {
        foreach ($volume['industryIdentifiers'] ?? [] as $identifier) {
            if (\is_string($identifier['identifier'] ?? null) && Isbn::toIsbn13($identifier['identifier']) === $isbn13) {
                return true;
            }
        }

        return false;
    }

    /**
     * Descriptions can contain HTML, such as <p>, <br> and <i>.
     */
    private static function toText(string $html): string
    {
        $text = preg_replace(['#<br\s*/?>#i', '#</p>#i'], ["\n", "\n\n"], $html);
        $text = html_entity_decode(strip_tags($text), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
        $text = preg_replace(['/[ \t]+/', '/ *\n */', '/\n{3,}/'], [' ', "\n", "\n\n"], $text);

        return trim(\Normalizer::normalize($text) ?: $text);
    }
}
