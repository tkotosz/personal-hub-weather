# weather

A [personal-hub](https://github.com/tkotosz/personal-hub) app built with the
[Turnout](https://turnout.readthedocs.io/) framework: the weather now and what is ahead at the
places the owner follows, from [Open-Meteo](https://open-meteo.com/).

- **Places:** at most ten, looked up by name and kept in the owner's order; the first is the one
  shown when none is asked for. Coordinates are rounded to two decimals (about a kilometer) before
  they are kept or sent anywhere, so a place never says which house is meant.
- **Forecasts:** the weather now, two days by the hour, a week by the day. The worker fetches each
  place's an hour after the last one, and a quarter of an hour after a failure; a place just added
  is fetched at once. Only the last forecast is kept. When Open-Meteo gives nothing the last one
  stays, with its age (`updatedAt`) and `failing`. What is over is left out when it is read.
- **Admin GraphQL** at `/graphql/admin` (`schema/admin.graphql`): `weatherPlaces`,
  `weather(place)`, `findWeatherPlaces(name)`, and `addWeatherPlace`, `removeWeatherPlace`,
  `promoteWeatherPlace`. SI units: degrees Celsius, meters per second, millimeters.
- **Tools for Claude** at `/mcp-tools/admin.graphql` (`mcp-tools/admin.graphql`):
  `weather_forecast` and `weather_places`.
- **No events:** nothing else needs to know when a forecast changes, so there is no outbox and no
  broker connection.
- `GET /health`, `GET /metrics` (`weather_places`, `weather_forecasts_failing`: places whose
  last fetch failed); JSON logs, traces, migrations in the `-migrate` container, as personal-hub's
  service contract asks. Kept in its own database.
- **Failed runs** kept to replay, a span for every Turnout run and stage, `runId` in the log line
  of a step that threw: see below.

## Failed runs

A run where a step threw (a request, a command, a use case run from a resolver) is kept as a file
in `var/traces/`, on the volume `weather-traces` (it lasts across versions). Only the failed runs,
without values (requests and data may be personal): what ran, on which rail, how long, and what
threw where. At most 200 a pipeline, the oldest removed first. The tests keep none. Every run and stage is also a span in the
traces (`tkotosz/turnout-opentelemetry`), inside the request's span.

The log line of a step that threw names its run (`runId` beside `traceId`);
so does its span in the monitoring (`turnout.run_id`). The run's file is
`var/traces/<pipeline>/<runId>.json`, its pipeline's document in `var/traces/_pipelines/`.

To replay one, copy the pipeline's folder and `_pipelines/` from where it runs (personal-hub's
`bin/run-fetch weather <run id>` does, and prints the folder), then, here, on the host:

```sh
vendor/bin/turnout view --traces <that folder>   # on boards, in the browser
vendor/bin/turnout run <run id> --traces <that folder>   # as text
```

In a running container: `vendor/bin/turnout runs --failed`.

## Open-Meteo

Free for private use up to 10,000 calls a day, without a key. Ten places are at most 960 calls a day,
and only while every one of them fails; 240 otherwise. Its data is under
[CC BY 4.0](https://creativecommons.org/licenses/by/4.0/): whatever shows it says
"Weather data by Open-Meteo.com" with a link.

## Working on it

```sh
make test      # Behat and PHPUnit, with a PostgreSQL of their own
make lint      # PHPStan (level max, the layers) and PHPCS
```

They need only Docker. To run a checkout on a local personal-hub: `make dev service=weather` there; its
`make contract-verify` checks the service with the others.

## The image

`tkotosz/personal-hub-weather:X.Y.Z`, published by the release `vX.Y.Z`. HTTP on port 8080: `/graphql/admin`,
`/mcp-tools/admin.graphql`, `/health`, `/metrics`. It asks `api.open-meteo.com` and
`geocoding-api.open-meteo.com` over HTTPS.

| Setting | What it is |
|---|---|
| `DATABASE_URL` | PostgreSQL, `postgresql://user:password@host:5432/database` |
| `OTEL_*` | OpenTelemetry's own settings; off without `OTEL_PHP_AUTOLOAD_ENABLED=true` |

| Command | When |
|---|---|
| (the image's own) | The HTTP server |
| `vendor/bin/turnout db:migrate` | Once before each new version starts |
| `vendor/bin/turnout worker:run` | All the time, one of it: fetches the forecasts |

It writes to `/tmp` and to `/app/var/traces` ("Failed runs"), the volume `weather-traces` on the hub.

## Layout and tests

As the Turnout skeleton (see `AGENTS.md`): `src/Domain/`, `src/Application/<UseCase>/`
(`ShowWeather`, `RefreshForecasts`, `AddPlace`, …), `src/Infrastructure/` (PostgreSQL, Open-Meteo, in memory), and the
ways in: `src/Presentation/Http/` and `src/Presentation/Cli/` (`db:migrate`, the worker). The five kinds of
tests: `features/` (Behat), `tests/Unit/`, `tests/Ports/`, `tests/Contract/` (in memory and
PostgreSQL), `tests/EndToEnd/`.
