<?php

namespace App\OpenLibrary;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(502)]
final class OpenLibraryUnavailableException extends \RuntimeException
{
}
