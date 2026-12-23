<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The source of the weather gave nothing this time: why, without naming a place. */
final readonly class SourceUnavailable implements DomainError
{
    #[NoThrow]
    public function __construct(public string $reason)
    {
    }
}
