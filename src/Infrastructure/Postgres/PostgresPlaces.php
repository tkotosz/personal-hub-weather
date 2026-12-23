<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use App\Domain\Coordinates;
use App\Domain\Place;
use App\Domain\PlaceAlreadyThere;
use App\Domain\PlaceId;
use App\Domain\PlaceName;
use App\Domain\Places;
use App\Domain\TimeZone;
use App\Infrastructure\Uuid7;
use PDO;
use PDOException;
use Psr\Clock\ClockInterface;
use RuntimeException;

/** The places in the table `places`, in the order of `position`. */
final readonly class PostgresPlaces implements Places
{
    public function __construct(private PDO $pdo, private ClockInterface $clock)
    {
    }

    public function nextId(): PlaceId
    {
        $id = PlaceId::from(Uuid7::at($this->clock->now()));

        return $id instanceof PlaceId ? $id : throw new RuntimeException('A UUID that is no id');
    }

    public function all(): array
    {
        try {
            $select = $this->pdo->prepare(
                'SELECT id, name, region, latitude, longitude, time_zone FROM places ORDER BY position, id',
            );
            $select->execute();

            return array_map(
                static fn (mixed $row): Place => self::place(is_array($row) ? $row : []),
                array_values($select->fetchAll(PDO::FETCH_ASSOC)),
            );
        } catch (PDOException $exception) {
            throw self::failed('read', $exception);
        }
    }

    public function add(Place $place): Place|PlaceAlreadyThere
    {
        $added = $this->change(
            'INSERT INTO places (id, name, region, latitude, longitude, time_zone, position)'
            . ' SELECT CAST(:id AS uuid), :name, :region, :latitude, :longitude, :zone, COALESCE(MAX(position), 0) + 1'
            . ' FROM places ON CONFLICT (latitude, longitude) DO NOTHING',
            [
                'id' => $place->id->asString(),
                'name' => $place->name->asString(),
                'region' => $place->region,
                'latitude' => sprintf('%.2F', $place->coordinates->latitude),
                'longitude' => sprintf('%.2F', $place->coordinates->longitude),
                'zone' => $place->timeZone->asString(),
            ],
        );

        return $added ? $place : new PlaceAlreadyThere();
    }

    public function remove(PlaceId $id): bool
    {
        return $this->change('DELETE FROM places WHERE id = :id', ['id' => $id->asString()]);
    }

    public function putFirst(PlaceId $id): bool
    {
        return $this->change(
            'UPDATE places SET position = (SELECT MIN(position) FROM places) - 1 WHERE id = :id',
            ['id' => $id->asString()],
        );
    }

    /**
     * @param array<string, string> $values
     * @return bool whether a row changed
     */
    private function change(string $sql, array $values): bool
    {
        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($values);

            return $statement->rowCount() > 0;
        } catch (PDOException $exception) {
            throw self::failed('changed', $exception);
        }
    }

    private static function failed(string $what, PDOException $exception): RuntimeException
    {
        return new RuntimeException("The places could not be $what: {$exception->getMessage()}", 0, $exception);
    }

    /** @param array<array-key, mixed> $row */
    private static function place(array $row): Place
    {
        $id = PlaceId::from(self::text($row, 'id'));
        $name = PlaceName::from(self::text($row, 'name'));
        $coordinates = Coordinates::from((float) self::text($row, 'latitude'), (float) self::text($row, 'longitude'));
        $timeZone = TimeZone::from(self::text($row, 'time_zone'));
        if (
            !$id instanceof PlaceId || !$name instanceof PlaceName || !$coordinates instanceof Coordinates
            || !$timeZone instanceof TimeZone
        ) {
            throw new RuntimeException('A stored place is not one');
        }

        return new Place($id, $name, self::text($row, 'region'), $coordinates, $timeZone);
    }

    /** @param array<array-key, mixed> $row */
    private static function text(array $row, string $column): string
    {
        $value = $row[$column] ?? null;

        return is_string($value) ? $value : throw new RuntimeException("A stored place has no $column");
    }
}
