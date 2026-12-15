CREATE TABLE shop (
    id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    display_name text NOT NULL CHECK (length(btrim(display_name)) > 0)
);

CREATE TABLE cashier (
    id      uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    shop_id uuid NOT NULL REFERENCES shop (id),
    name    text NOT NULL CHECK (length(btrim(name)) > 0),
    active  boolean NOT NULL DEFAULT true,
    UNIQUE (shop_id, name)
);

CREATE TABLE product (
    id             uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    shop_id        uuid NOT NULL REFERENCES shop (id),
    name           text NOT NULL CHECK (length(btrim(name)) > 0),
    price_centavos integer NOT NULL CHECK (price_centavos > 0),
    active         boolean NOT NULL DEFAULT true
);
