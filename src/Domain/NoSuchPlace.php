<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** No place is kept under this. */
final readonly class NoSuchPlace implements DomainError
{
    #[NoThrow]
    public function __construct()
    {
    }
}
