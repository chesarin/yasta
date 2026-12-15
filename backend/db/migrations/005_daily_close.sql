CREATE TABLE daily_close (
    id                 uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    business_day_id    uuid NOT NULL UNIQUE REFERENCES business_day (id),
    collected_count    integer NOT NULL CHECK (collected_count >= 0),
    collected_centavos bigint NOT NULL CHECK (collected_centavos >= 0),
    missing_count      integer NOT NULL CHECK (missing_count >= 0),
    missing_centavos   bigint NOT NULL CHECK (missing_centavos >= 0),
    warning_count      integer NOT NULL CHECK (warning_count >= 0),
    warning_centavos   bigint NOT NULL CHECK (warning_centavos >= 0),
    closed_at          timestamptz NOT NULL
);

CREATE TABLE daily_close_cashier (
    daily_close_id     uuid NOT NULL REFERENCES daily_close (id),
    cashier_id         uuid NOT NULL REFERENCES cashier (id),
    cashier_name       text NOT NULL,
    collected_count    integer NOT NULL CHECK (collected_count >= 0),
    collected_centavos bigint NOT NULL CHECK (collected_centavos >= 0),
    missing_count      integer NOT NULL CHECK (missing_count >= 0),
    missing_centavos   bigint NOT NULL CHECK (missing_centavos >= 0),
    PRIMARY KEY (daily_close_id, cashier_id)
);
