<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** As many places as the service follows are kept already. */
final readonly class TooManyPlaces implements DomainError
{
    public const int MOST = 10;

    #[NoThrow]
    public function __construct()
    {
    }
}
