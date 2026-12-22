ALTER TABLE products ADD COLUMN specs TEXT NULL;
ALTER TABLE products ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0;
CREATE INDEX idx_products_featured ON products (is_featured, status);
