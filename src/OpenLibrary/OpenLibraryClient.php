<?php

namespace App\OpenLibrary;

use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Reads books from the Open Library API: https://openlibrary.org/developers/api.
 */
final class OpenLibraryClient
{
    private const SEARCH_FIELDS = 'key,title,author_name,cover_i,first_publish_year';
    private const WORK_FIELDS = 'key,title,author_name,cover_i,first_publish_year,number_of_pages_median,publisher,editions,editions.language,editions.isbn';
    private const COVER_URL = 'https://covers.openlibrary.org/b/id/%d-L.jpg';

    public function __construct(
        #[Target('open_library.client')]
        private readonly HttpClientInterface $openLibraryClient,
    ) {
    }

    /**
     * Searches by ISBN when the query is a valid ISBN, and by title otherwise.
     *
     * @return list<SearchResult>
     */
    public function search(string $query, int $limit = 20): array
    {
        $isbn13 = Isbn::toIsbn13($query);
        $criteria = null !== $isbn13 ? ['isbn' => $isbn13] : ['title' => trim($query)];

        $data = $this->get('/search.json', $criteria + ['fields' => self::SEARCH_FIELDS, 'limit' => $limit]);

        $results = [];
        foreach ($data['docs'] ?? [] as $doc) {
            $workKey = self::workKeyFromPath($doc['key'] ?? '');
            $title = self::text($doc['title'] ?? null);
            if (null === $workKey || null === $title) {
                continue;
            }

            $results[] = new SearchResult(
                $workKey,
                $title,
                self::authors($doc['author_name'] ?? null),
                self::positiveInt($doc['first_publish_year'] ?? null),
                self::coverUrl($doc['cover_i'] ?? null),
            );
        }

        return $results;
    }

    /**
     * @throws BookNotFoundException when Open Library has no edition with this ISBN
     */
    public function fetchEdition(string $isbn13): Edition
    {
        $edition = $this->get('/isbn/'.rawurlencode($isbn13).'.json');

        $workKey = self::workKeyFromPath($edition['works'][0]['key'] ?? '');
        if (null === $workKey) {
            throw new BookNotFoundException(\sprintf('The edition with ISBN %s is not linked to a work in Open Library.', $isbn13));
        }

        return new Edition(
            $workKey,
            $isbn13,
            self::text($edition['publishers'][0] ?? null),
            self::year($edition['publish_date'] ?? null),
            self::positiveInt($edition['number_of_pages'] ?? null),
            self::coverUrl(self::firstValidCover($edition['covers'] ?? [])),
        );
    }

    /**
     * Fetches a work. When an edition is given, its ISBN, publisher, page count and cover replace those of the work.
     *
     * @throws BookNotFoundException when Open Library has no work with this key
     */
    public function fetchBook(string $workKey, ?Edition $edition = null): BookData
    {
        $work = $this->get('/works/'.rawurlencode($workKey).'.json');

        // The work endpoint gives author keys only. The search index gives author names and edition data in one request.
        $doc = $this->searchWork($workKey);

        $title = self::text($work['title'] ?? null) ?? self::text($doc['title'] ?? null);
        if (null === $title) {
            throw new BookNotFoundException(\sprintf('The work %s has no title in Open Library.', $workKey));
        }

        $description = $work['description'] ?? null;
        if (\is_array($description)) {
            $description = $description['value'] ?? null;
        }

        return new BookData(
            workKey: $workKey,
            title: $title,
            author: self::authors($doc['author_name'] ?? null),
            isbn13: $edition?->isbn13,
            coverUrl: $edition?->coverUrl
                ?? self::coverUrl($doc['cover_i'] ?? null)
                ?? self::coverUrl(self::firstValidCover($work['covers'] ?? [])),
            publisher: $edition?->publisher ?? self::text($doc['publisher'][0] ?? null),
            publishedYear: self::positiveInt($doc['first_publish_year'] ?? null)
                ?? self::year($work['first_publish_date'] ?? null)
                ?? $edition?->publishedYear,
            pageCount: $edition?->pageCount ?? self::positiveInt($doc['number_of_pages_median'] ?? null),
            synopsis: self::text($description, maxLength: null),
            spanishEditionIsbn: self::spanishEditionIsbn($doc),
        );
    }

    /**
     * Returns the ISBN of an edition of the work in Spanish, or null when Open Library knows none.
     *
     * @throws BookNotFoundException
     * @throws OpenLibraryUnavailableException
     */
    public function findSpanishEditionIsbn(string $workKey): ?string
    {
        return self::spanishEditionIsbn($this->searchWork($workKey));
    }

    /**
     * @return array<string, mixed> the search document of the work, empty when the search index does not have it
     */
    private function searchWork(string $workKey): array
    {
        // With "lang", the "editions" field contains the edition that matches this language best.
        $search = $this->get('/search.json', ['q' => 'key:/works/'.$workKey, 'lang' => 'es', 'fields' => self::WORK_FIELDS, 'limit' => 1]);

        return $search['docs'][0] ?? [];
    }

    /**
     * @param array<string, mixed> $doc
     */
    private static function spanishEditionIsbn(array $doc): ?string
    {
        $edition = $doc['editions']['docs'][0] ?? [];

        // The best match can be in another language, when the work has no edition in Spanish.
        if (!\in_array('spa', $edition['language'] ?? [], true)) {
            return null;
        }

        foreach ($edition['isbn'] ?? [] as $isbn) {
            if (\is_string($isbn) && null !== $isbn13 = Isbn::toIsbn13($isbn)) {
                return $isbn13;
            }
        }

        return null;
    }

    /**
     * @param array<string, scalar> $query
     *
     * @return array<string, mixed>
     */
    private function get(string $path, array $query = []): array
    {
        try {
            return $this->openLibraryClient->request('GET', $path, ['query' => $query])->toArray();
        } catch (ClientExceptionInterface $e) {
            if (404 === $e->getResponse()->getStatusCode()) {
                throw new BookNotFoundException('Open Library has no book for this reference.', previous: $e);
            }

            throw new OpenLibraryUnavailableException('Open Library returned an error.', previous: $e);
        } catch (ExceptionInterface $e) {
            throw new OpenLibraryUnavailableException('Open Library cannot be reached.', previous: $e);
        }
    }

    private static function workKeyFromPath(mixed $path): ?string
    {
        return \is_string($path) && preg_match('#^/works/(OL\d+W)$#', $path, $matches) ? $matches[1] : null;
    }

    private static function authors(mixed $names): ?string
    {
        if (!\is_array($names)) {
            return null;
        }

        $names = array_filter(array_map(self::text(...), $names));

        return self::text(implode(', ', array_unique($names)));
    }

    /**
     * Open Library uses -1 for a cover that was removed.
     *
     * @param array<mixed> $covers
     */
    private static function firstValidCover(array $covers): ?int
    {
        foreach ($covers as $cover) {
            if (\is_int($cover) && $cover > 0) {
                return $cover;
            }
        }

        return null;
    }

    private static function coverUrl(mixed $coverId): ?string
    {
        return \is_int($coverId) && $coverId > 0 ? \sprintf(self::COVER_URL, $coverId) : null;
    }

    /**
     * Dates are free text, such as "1997", "Nov 12, 1972" or "2004-05".
     */
    private static function year(mixed $date): ?int
    {
        return \is_string($date) && preg_match('/\b(\d{4})\b/', $date, $matches) ? (int) $matches[1] : null;
    }

    private static function positiveInt(mixed $value): ?int
    {
        return \is_int($value) && $value > 0 ? $value : null;
    }

    /**
     * Trims the text and normalizes it to NFC: some names come decomposed ("García"), and would not match a search for "García".
     */
    private static function text(mixed $value, ?int $maxLength = 255): ?string
    {
        if (!\is_string($value)) {
            return null;
        }

        $value = trim(\Normalizer::normalize($value) ?: $value);
        if (null !== $maxLength) {
            $value = mb_substr($value, 0, $maxLength);
        }

        return '' === $value ? null : $value;
    }
}
