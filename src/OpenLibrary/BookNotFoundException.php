<?php

namespace App\OpenLibrary;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(404)]
final class BookNotFoundException extends \RuntimeException
{
}
