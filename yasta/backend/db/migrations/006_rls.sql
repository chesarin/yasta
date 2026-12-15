ALTER TABLE shop ENABLE ROW LEVEL SECURITY;
ALTER TABLE cashier ENABLE ROW LEVEL SECURITY;
ALTER TABLE product ENABLE ROW LEVEL SECURITY;
ALTER TABLE business_day ENABLE ROW LEVEL SECURITY;
ALTER TABLE ticket ENABLE ROW LEVEL SECURITY;
ALTER TABLE ticket_line ENABLE ROW LEVEL SECURITY;
ALTER TABLE payment_attempt ENABLE ROW LEVEL SECURITY;
ALTER TABLE payment_notice ENABLE ROW LEVEL SECURITY;
ALTER TABLE daily_close ENABLE ROW LEVEL SECURITY;
ALTER TABLE daily_close_cashier ENABLE ROW LEVEL SECURITY;

-- anon (browser, no login): read-only on catalog and tickets. No access to payment_notice or payment_attempt.
-- The API connects with a role that bypasses RLS (the Supabase database owner / postgres role) and is the only writer.
CREATE POLICY anon_select_shop ON shop FOR SELECT TO anon USING (true);
CREATE POLICY anon_select_cashier ON cashier FOR SELECT TO anon USING (true);
CREATE POLICY anon_select_product ON product FOR SELECT TO anon USING (true);
CREATE POLICY anon_select_ticket ON ticket FOR SELECT TO anon USING (true);
CREATE POLICY anon_select_ticket_line ON ticket_line FOR SELECT TO anon USING (true);

REVOKE ALL ON ALL TABLES IN SCHEMA public FROM anon;
GRANT SELECT ON shop, cashier, product, ticket, ticket_line TO anon;

-- Only ticket updates reach the browser.
ALTER PUBLICATION supabase_realtime ADD TABLE ticket;
