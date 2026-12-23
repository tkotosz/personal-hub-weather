<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/** The last forecast that came for a place, if one has, and when the source was last asked. */
final readonly class KeptForecast
{
    /** How long after a forecast the next one is asked for, and how long after a failure. */
    private const int EVERY_SECONDS = 3600;
    private const int AGAIN_SECONDS = 900;

    private function __construct(
        public ?Forecast $forecast,
        public ?DateTimeImmutable $fetchedAt,
        public ?DateTimeImmutable $askedAt,
    ) {
    }

    /** Nothing yet: the place is new. */
    public static function none(): self
    {
        return new self(null, null, null);
    }

    public static function fetched(Forecast $forecast, DateTimeImmutable $at): self
    {
        return new self($forecast, $at, $at);
    }

    /** The source gave nothing: the forecast from before stays. */
    public function failed(DateTimeImmutable $at): self
    {
        return new self($this->forecast, $this->fetchedAt, $at);
    }

    /** With only what of the forecast is not over yet. */
    public function aheadOf(DateTimeImmutable $time, TimeZone $timeZone): self
    {
        return new self($this->forecast?->from($time, $timeZone), $this->fetchedAt, $this->askedAt);
    }

    /** Whether the source gave nothing the last time it was asked. */
    public function isFailing(): bool
    {
        return $this->askedAt !== null
            && ($this->fetchedAt === null || $this->askedAt->getTimestamp() > $this->fetchedAt->getTimestamp());
    }

    public function isDueAt(DateTimeImmutable $time): bool
    {
        return $this->askedAt === null || $time->getTimestamp() - $this->askedAt->getTimestamp()
            >= ($this->isFailing() ? self::AGAIN_SECONDS : self::EVERY_SECONDS);
    }
}
