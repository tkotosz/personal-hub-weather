<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** A place with the same (rounded) coordinates is kept already: its forecast would be the same. */
final readonly class PlaceAlreadyThere implements DomainError
{
    #[NoThrow]
    public function __construct()
    {
    }
}
