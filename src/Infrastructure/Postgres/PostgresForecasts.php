<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use App\Domain\Forecasts;
use App\Domain\KeptForecast;
use App\Domain\PlaceId;
use PDO;
use PDOException;
use RuntimeException;

/** The last forecast of each place, a document in the table `forecasts`. */
final readonly class PostgresForecasts implements Forecasts
{
    public function __construct(private PDO $pdo)
    {
    }

    public function of(PlaceId $place): KeptForecast
    {
        try {
            $select = $this->pdo->prepare(
                'SELECT forecast::text AS forecast, ' . Times::column('fetched_at') . ', '
                . Times::column('asked_at') . ' FROM forecasts WHERE place_id = :place',
            );
            $select->execute(['place' => $place->asString()]);
            $row = $select->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            throw self::failed('read', $exception);
        }
        if (!is_array($row)) {
            return KeptForecast::none();
        }
        $askedAt = Times::read($row['asked_at'] ?? null);
        $fetchedAt = Times::read($row['fetched_at'] ?? null);
        $forecast = is_string($row['forecast'] ?? null) ? ForecastDocument::read($row['forecast']) : null;
        $kept = $forecast === null || $fetchedAt === null
            ? KeptForecast::none()
            : KeptForecast::fetched($forecast, $fetchedAt);
        if ($fetchedAt !== null && $forecast === null) {
            // a document this version cannot read: as if there were none, so it is asked for at once
            return $kept;
        }

        $answered = $askedAt === null || $askedAt->format('U.u') === $fetchedAt?->format('U.u');

        return $answered ? $kept : $kept->failed($askedAt);
    }

    public function keep(PlaceId $place, KeptForecast $forecast): void
    {
        try {
            // from the places, so that one removed meanwhile gets no row
            $this->pdo->prepare(
                'INSERT INTO forecasts (place_id, forecast, fetched_at, asked_at)'
                . ' SELECT id, CAST(:forecast AS jsonb), CAST(:fetched AS timestamptz), CAST(:asked AS timestamptz)'
                . ' FROM places WHERE id = :place ON CONFLICT (place_id) DO UPDATE SET forecast = EXCLUDED.forecast,'
                . ' fetched_at = EXCLUDED.fetched_at, asked_at = EXCLUDED.asked_at',
            )->execute([
                'place' => $place->asString(),
                'forecast' => $forecast->forecast === null ? null : ForecastDocument::write($forecast->forecast),
                'fetched' => Times::write($forecast->fetchedAt),
                'asked' => Times::write($forecast->askedAt),
            ]);
        } catch (PDOException $exception) {
            throw self::failed('kept', $exception);
        }
    }

    private static function failed(string $what, PDOException $exception): RuntimeException
    {
        return new RuntimeException("The forecast could not be $what: {$exception->getMessage()}", 0, $exception);
    }
}
