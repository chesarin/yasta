-- Insertion order of attempts, so "latest QR" is deterministic even when two share a created_at.
ALTER TABLE payment_attempt ADD COLUMN seq bigint GENERATED ALWAYS AS IDENTITY;
CREATE INDEX payment_attempt_ticket_seq ON payment_attempt (ticket_id, seq);
