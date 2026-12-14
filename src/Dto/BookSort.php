<?php

namespace App\Dto;

enum BookSort: string
{
    /** Highest average rating first. */
    case Rating = 'rating';

    /** Most recently added to the app first. */
    case Recent = 'recent';
}
