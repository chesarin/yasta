CREATE TABLE ticket (
    id                       uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    shop_id                  uuid NOT NULL REFERENCES shop (id),
    business_day_id          uuid NOT NULL REFERENCES business_day (id),
    cashier_id               uuid NOT NULL REFERENCES cashier (id),
    status                   text NOT NULL CHECK (status IN ('awaiting_payment', 'confirmed', 'cancelled')),
    total_centavos           integer NOT NULL CHECK (total_centavos > 0),
    idempotency_key          text NOT NULL UNIQUE,
    created_at               timestamptz NOT NULL DEFAULT now(),
    confirmed_at             timestamptz,
    cancelled_at             timestamptz,
    confirmed_transaction_id text UNIQUE,
    CHECK ((status = 'confirmed') = (confirmed_at IS NOT NULL AND confirmed_transaction_id IS NOT NULL)),
    CHECK ((status = 'cancelled') = (cancelled_at IS NOT NULL))
);

-- A close of 200 tickets is one indexed read.
CREATE INDEX ticket_day_status ON ticket (business_day_id, status);

CREATE TABLE ticket_line (
    ticket_id           uuid NOT NULL REFERENCES ticket (id),
    product_id          uuid NOT NULL REFERENCES product (id),
    product_name        text NOT NULL,
    unit_price_centavos integer NOT NULL CHECK (unit_price_centavos > 0),
    quantity            integer NOT NULL CHECK (quantity >= 1),
    line_total_centavos integer NOT NULL CHECK (line_total_centavos = unit_price_centavos * quantity),
    PRIMARY KEY (ticket_id, product_id)
);
