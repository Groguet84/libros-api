<?php

namespace App\GoogleBooks;

/**
 * Google Books returned an error, such as an exceeded daily quota or an invalid API key, or cannot be reached.
 */
final class GoogleBooksUnavailableException extends \RuntimeException
{
}
