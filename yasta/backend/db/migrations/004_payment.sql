CREATE TABLE payment_attempt (
    id              uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    ticket_id       uuid NOT NULL REFERENCES ticket (id),
    codi_qr_id      text NOT NULL UNIQUE,
    num_ref         text NOT NULL CHECK (num_ref ~ '^[0-9]{1,7}$'),
    qr_string       text NOT NULL,
    amount_centavos integer NOT NULL CHECK (amount_centavos > 0),
    expires_at      timestamptz NOT NULL,
    created_at      timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX payment_attempt_ticket ON payment_attempt (ticket_id, created_at);
CREATE INDEX payment_attempt_num_ref ON payment_attempt (num_ref);

-- No payer CLABE, bank code, account type, or tracking key. They are discarded before storage.
CREATE TABLE payment_notice (
    id              uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    webhook_id      text UNIQUE,
    transaction_id  text NOT NULL UNIQUE,
    codi_qr_id      text,
    num_ref         text,
    amount_centavos integer NOT NULL CHECK (amount_centavos >= 0),
    business_day_id uuid NOT NULL REFERENCES business_day (id),
    ticket_id       uuid REFERENCES ticket (id),
    outcome         text NOT NULL CHECK (outcome IN ('applied', 'exception')),
    reason          text CHECK (reason IN ('unknown_ticket', 'cancelled_ticket', 'day_closed', 'amount_mismatch', 'fee_or_tip', 'already_confirmed')),
    received_at     timestamptz NOT NULL DEFAULT now(),
    CHECK ((outcome = 'applied') = (reason IS NULL))
);

CREATE INDEX payment_notice_day ON payment_notice (business_day_id);
