<?php

namespace App\Tests\OpenLibrary;

use App\OpenLibrary\Isbn;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class IsbnTest extends TestCase
{
    #[TestWith(['9780261103573', '9780261103573'])]
    #[TestWith(['978-0-261-10357-3', '9780261103573'])]
    #[TestWith(['0261103571', '9780261103573'])]
    #[TestWith(['0-261-10357-1', '9780261103573'])]
    #[TestWith(['080442957x', '9780804429573'])]
    public function testValidIsbn(string $value, string $isbn13): void
    {
        self::assertSame($isbn13, Isbn::toIsbn13($value));
    }

    #[TestWith(['9780261103574'])]
    #[TestWith(['0261103572'])]
    #[TestWith(['El señor de los anillos'])]
    #[TestWith(['12345'])]
    #[TestWith([''])]
    public function testInvalidIsbn(string $value): void
    {
        self::assertNull(Isbn::toIsbn13($value));
    }
}
