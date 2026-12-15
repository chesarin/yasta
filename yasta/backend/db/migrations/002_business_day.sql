CREATE TABLE business_day (
    id        uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    shop_id   uuid NOT NULL REFERENCES shop (id),
    status    text NOT NULL CHECK (status IN ('open', 'closed')),
    opened_at timestamptz NOT NULL DEFAULT now(),
    closed_at timestamptz,
    CHECK ((status = 'open' AND closed_at IS NULL) OR (status = 'closed' AND closed_at IS NOT NULL))
);

-- Exactly one open day per shop.
CREATE UNIQUE INDEX business_day_one_open_per_shop ON business_day (shop_id) WHERE status = 'open';
