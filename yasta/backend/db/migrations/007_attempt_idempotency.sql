-- A replacement QR is requested with an Idempotency-Key. A repeat returns the same attempt.
ALTER TABLE payment_attempt ADD COLUMN idempotency_key text UNIQUE;
