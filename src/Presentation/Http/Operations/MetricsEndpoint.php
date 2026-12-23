<?php

declare(strict_types=1);

namespace App\Presentation\Http\Operations;

use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Http\Respond;
use Turnout\Http\Routing\Matched;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/**
 * GET /metrics (personal-hub contract): Prometheus text, metric names `weather_…`, read from the
 * database at each scrape: the places followed, and those whose forecast did not come.
 */
final readonly class MetricsEndpoint
{
    public function __construct(private PDO $pdo, private Respond $respond)
    {
    }

    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Metrics endpoint')
            ->pipe(Route::get('/metrics'))
            ->pipe(fn (Matched $matched): ResponseInterface => $this->respond
                ->text(200, $this->text())
                ->withHeader('content-type', 'text/plain; version=0.0.4; charset=utf-8'));
    }

    private function text(): string
    {
        return implode("\n", [
            '# HELP weather_places Places whose weather is followed.',
            '# TYPE weather_places gauge',
            'weather_places ' . $this->count('SELECT COUNT(*) FROM places'),
            '# HELP weather_forecasts_failing Places whose forecast did not come the last time it was asked for.',
            '# TYPE weather_forecasts_failing gauge',
            'weather_forecasts_failing ' . $this->count(
                'SELECT COUNT(*) FROM forecasts WHERE fetched_at IS NULL OR asked_at > fetched_at',
            ),
        ]) . "\n";
    }

    /** @param literal-string $sql */
    private function count(string $sql): int
    {
        $count = $this->pdo->query($sql);

        return $count === false ? 0 : (int) $count->fetchColumn();
    }
}
