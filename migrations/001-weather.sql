-- The owner's places in their order. Coordinates are kept rounded to two decimals (about a kilometer).
CREATE TABLE places (
    id uuid PRIMARY KEY,
    name TEXT NOT NULL,
    region TEXT NOT NULL,
    latitude NUMERIC(4, 2) NOT NULL,
    longitude NUMERIC(5, 2) NOT NULL,
    time_zone TEXT NOT NULL,
    position INTEGER NOT NULL,
    UNIQUE (latitude, longitude)
);

-- The last forecast of each place, as one document: it is replaced whole and read whole.
CREATE TABLE forecasts (
    place_id uuid PRIMARY KEY REFERENCES places (id) ON DELETE CASCADE,
    forecast jsonb,
    fetched_at TIMESTAMPTZ,
    asked_at TIMESTAMPTZ NOT NULL
);
