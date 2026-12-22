ALTER TABLE products ADD COLUMN low_stock_threshold INT UNSIGNED NOT NULL DEFAULT 10;
CREATE INDEX idx_products_stock ON products (stock, id);
