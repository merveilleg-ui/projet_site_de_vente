ALTER TABLE clients
    ADD COLUMN ID_STRIPE VARCHAR(255)
        CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD UNIQUE KEY uq_clients_stripe_customer (ID_STRIPE);

ALTER TABLE articles
    ADD COLUMN ID_STRIPE VARCHAR(255)
        CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD COLUMN ID_STRIPE_PRICE VARCHAR(255)
        CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD UNIQUE KEY uq_articles_stripe_product (ID_STRIPE),
    ADD UNIQUE KEY uq_articles_stripe_price (ID_STRIPE_PRICE);

ALTER TABLE commandes
    ADD COLUMN stripe_session_id VARCHAR(255)
        CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD UNIQUE KEY uq_commandes_stripe_session_article
        (stripe_session_id, id_art);
