# Libros API

A REST API to rate and review books, in the style of FilmAffinity. Users import books from
[Open Library](https://openlibrary.org), give them a rating from 1 to 10 and write a review. The
book page shows the average rating, the number of votes and the reviews.

This repository contains the API only. A Flutter app will use it.

## Stack

- PHP 8.4 and Symfony 8.2
- Doctrine ORM 3 and Doctrine Migrations, on MariaDB
- LexikJWTAuthenticationBundle for the JWT tokens
- Symfony HttpClient for the Open Library API
- PHPUnit, with DAMADoctrineTestBundle (each test runs in a transaction that is rolled back)

## Requirements

- PHP 8.4 with the `pdo_mysql` and `openssl` extensions
- Composer
- MariaDB 10.10 or later. The tables use the `utf8mb4_uca1400_ai_ci` collation, so that a search
  for "garcia" finds "García".
- The [Symfony CLI](https://symfony.com/download) (optional, to run a local web server)

## Installation

1. Install the dependencies:

   ```bash
   composer install
   ```

2. Create a `.env.local` file. Git ignores this file, so the values stay on your machine:

   ```dotenv
   DATABASE_URL="mysql://USER:PASSWORD@127.0.0.1:3306/libros?serverVersion=11.8.0-MariaDB&charset=utf8mb4"
   JWT_PASSPHRASE=a-long-random-value
   # Open Library asks API clients to add a contact to the User-Agent.
   OPEN_LIBRARY_USER_AGENT="libros-api/1.0 (you@example.com)"
   GOOGLE_BOOKS_API_KEY=your-key
   ```

   Set `serverVersion` to the version of your server (`SELECT VERSION();`).

   The Google Books key gives the synopsis in Spanish (see [Synopsis](#synopsis)). Without it, the
   synopsis comes from Open Library, usually in English. To create a key: in the
   [Google Cloud console](https://console.cloud.google.com/), enable the Books API, then create an API
   key in *APIs & Services > Credentials*. The console shows the daily quota of the key.

   The Flutter web app runs on another origin, so the API sends CORS headers
   (`nelmio/cors-bundle`). By default, `.env` allows `localhost` and `127.0.0.1` on any port. In
   production, set `CORS_ALLOW_ORIGIN` to a regular expression that matches the origin of the web
   app, for example `CORS_ALLOW_ORIGIN='^https://libros\.example\.com$'`. The Android app does
   not need CORS.

3. Generate the key pair that signs the tokens. The command uses `JWT_PASSPHRASE` and writes the
   keys to `config/jwt/`, which git ignores:

   ```bash
   php bin/console lexik:jwt:generate-keypair
   ```

4. Create the database and its tables:

   ```bash
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate
   ```

5. Start a web server:

   ```bash
   symfony serve -d
   ```

## Tests

Symfony does not load `.env.local` in the `test` environment. Put the database URL in
`.env.test.local` too. Doctrine adds the `_test` suffix to the database name, so the tests use a
separate `libros_test` database:

```dotenv
DATABASE_URL="mysql://USER:PASSWORD@127.0.0.1:3306/libros?serverVersion=11.8.0-MariaDB&charset=utf8mb4"
```

Then create the test database once, and run the tests:

```bash
php bin/console doctrine:database:create --env=test
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php bin/phpunit
```

The tests make no request to Open Library or Google Books. `tests/MockResponseFactory.php` answers
with the responses in `tests/fixtures/`. The Open Library responses were recorded from the real API.
One Google Books response was recorded from the real API. The others were written by hand, following
the documentation of the API. In the `test` environment, the tokens are signed with a shared secret
(HS256), so the tests need no key pair.

## API

All the endpoints are under `/api` and use JSON. To call an endpoint that needs authentication,
send the token in the `Authorization: Bearer <token>` header. A token is valid for one hour.

| Method and path | Auth | Description |
|---|---|---|
| `POST /api/register` | no | Create an account |
| `POST /api/login` | no | Get a token |
| `GET /api/me` | yes | The current user |
| `GET /api/openlibrary/search?q=` | yes | Search Open Library by title or ISBN |
| `POST /api/books` | yes | Import a book from Open Library |
| `GET /api/books` | no | List the books |
| `GET /api/books/{id}` | no | A book, with its rating and its first 10 reviews |
| `GET /api/books/{id}/reviews` | no | The reviews of a book |
| `POST /api/books/{id}/reviews` | yes | Review a book |
| `PATCH /api/reviews/{id}` | yes, author only | Edit a review |
| `DELETE /api/reviews/{id}` | yes, author only | Delete a review |

### Accounts

```bash
curl -X POST http://localhost:8000/api/register -H 'Content-Type: application/json' \
  -d '{"email": "ana@example.com", "password": "secret-password", "displayName": "Ana"}'

curl -X POST http://localhost:8000/api/login -H 'Content-Type: application/json' \
  -d '{"email": "ana@example.com", "password": "secret-password"}'
# {"token": "eyJ0eXAiOiJKV1Qi..."}
```

The password needs at least 8 characters. The display name needs 2 to 50 characters. Other users
see the display name, never the email.

### Adding a book

First, search Open Library. When the query is a valid ISBN-10 or ISBN-13, the API searches by ISBN.
Otherwise, it searches by title. `bookId` is the id of the book in this app, or `null` when nobody
imported the book yet.

```bash
curl 'http://localhost:8000/api/openlibrary/search?q=cien+años+de+soledad' -H "Authorization: Bearer $TOKEN"
# {"items": [{"workKey": "OL274505W", "title": "Cien años de soledad", "author": "Gabriel García Márquez",
#             "publishedYear": 1967, "coverUrl": "https://covers.openlibrary.org/b/id/12627383-L.jpg", "bookId": null}, ...]}
```

Then import the book with its `workKey`, or with an `isbn`:

```bash
curl -X POST http://localhost:8000/api/books -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' -d '{"isbn": "9788497592208"}'
```

The response is `201 Created` when the book is new. When the book is already in the database, the
response is `200 OK` with the existing book. Two editions of the same book are one book: the API
compares the Open Library *work*, which groups all the editions, and the ISBN.

An import by ISBN takes the publisher, the page count and the cover of that edition. An import by
work key takes the data of the work: the first publisher that Open Library lists, the median page
count, and no ISBN. In both cases the year is the year of the first publication.

#### Synopsis

Open Library describes the work, usually in English. Google Books describes each edition, so a
Spanish edition has a synopsis in Spanish. The import takes the synopsis from Google Books first:

1. It searches Google Books by the ISBN of the book. A book imported by work key has no ISBN: the
   import uses the ISBN of a Spanish edition of the work, if Open Library knows one. This ISBN is not
   saved, because it can be another edition than the one the user chose.
2. When Google Books has no description, or when it cannot be reached, the synopsis comes from Open
   Library. Google Books never makes an import fail.

Google Books has no description for many Spanish editions, so many books keep the synopsis of Open
Library. The import ignores a volume that Google Books does not mark as Spanish, and a volume whose
ISBNs do not include the ISBN searched: for some ISBNs, Google Books returns another book.

To update the synopsis of the books that are already saved, for example after you add the Google
Books key:

```bash
php bin/console app:books:refresh-synopsis --dry-run   # show what would change
php bin/console app:books:refresh-synopsis -v          # update, with one line per book
```

The command keeps the current synopsis when Google Books has none. When Google Books stops answering,
for example because the daily quota is exceeded, the command stops and gives the id to continue from
with `--from-id`. `--book=ID` updates one book.

### Listing books

`GET /api/books` accepts these query parameters:

| Parameter | Default | Description |
|---|---|---|
| `q` | | Search in the title and the author |
| `sort` | `recent` | `recent`: the books added last come first. `rating`: the highest average rating comes first. |
| `minVotes` | `1` | With `sort=rating`, the books with fewer votes come after the others, so that a book with a single 10 does not come first. |
| `page` | `1` | |
| `limit` | `20` | From 1 to 50 |

```bash
curl 'http://localhost:8000/api/books?sort=rating&minVotes=3&q=garcia'
# {"items": [...], "page": 1, "limit": 20, "total": 2, "pages": 1}
```

`GET /api/books/{id}/reviews` accepts `page` and `limit` (default 10), and returns the most
recent reviews first.

### Reviews

```bash
curl -X POST http://localhost:8000/api/books/1/reviews -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' -d '{"rating": 9, "body": "Macondo."}'

curl -X PATCH http://localhost:8000/api/reviews/1 -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' -d '{"rating": 10}'

curl -X DELETE http://localhost:8000/api/reviews/1 -H "Authorization: Bearer $TOKEN"
```

The rating is an integer from 1 to 10. The body is required, with at most 5000 characters. A user
can review a book once. A second review of the same book gets `409 Conflict`: edit the first one
instead. `PATCH` changes only the fields that the request contains.

### Errors

Errors use the [problem details](https://www.rfc-editor.org/rfc/rfc9457) format
(`application/problem+json`). A validation error has the status `422` and lists the invalid
fields in `violations`:

```json
{
  "type": "https://symfony.com/errors/validation",
  "title": "Validation Failed",
  "status": 422,
  "detail": "rating: This value should be between 1 and 10.",
  "violations": [{"propertyPath": "rating", "title": "This value should be between 1 and 10.", ...}]
}
```

| Status | When |
|---|---|
| `401` | No token, an expired token, or wrong credentials on login |
| `403` | The review belongs to another user |
| `404` | The book or the review does not exist, or Open Library has no book for this reference |
| `409` | The user already reviewed this book |
| `422` | The request is not valid |
| `502` | Open Library cannot be reached or returned an error |

In production, `detail` contains the status text and not the exception message, except for
validation errors. Clients must use the status code.

## Design notes

- **Rating cache.** The `book` table stores `average_rating` and `ratings_count`, so that the list
  can be sorted by rating without an aggregate query. `App\Review\ReviewManager` computes them again
  in the same transaction as each change to a review. It locks the row of the book first, so that two
  reviews written at the same time do not compute the average from stale data.
- **One review per user and book.** A unique index on `(user_id, book_id)` enforces the rule in the
  database, in addition to the check in `ReviewManager`.
- **Open Library data.** The work endpoint gives the synopsis but only the keys of the authors. The
  search endpoint gives the names of the authors and the data of the editions in one request.
  `App\OpenLibrary\OpenLibraryClient` uses both. It normalizes the text to Unicode NFC, because
  Open Library returns some names in a decomposed form.

## Next steps

- Refresh tokens, so that the app does not ask for the password every hour
  (for example with `gesdinet/jwt-refresh-token-bundle`).
- A rate limit on `/api/login` (`login_throttling` in the firewall, with `symfony/rate-limiter`).
