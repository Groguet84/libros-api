<?php

namespace App\Review;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(409)]
final class DuplicateReviewException extends \RuntimeException
{
}
