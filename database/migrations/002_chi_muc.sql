CREATE INDEX idx_products_status_updated ON products (status, updated_at, id);
CREATE INDEX idx_products_status_price ON products (status, price, id);
CREATE INDEX idx_products_cat_status_updated ON products (category_id, status, updated_at, id);
CREATE INDEX idx_products_cat_status_price ON products (category_id, status, price, id);
CREATE FULLTEXT INDEX ft_products_name ON products (name);
CREATE INDEX idx_images_product_primary ON product_images (product_id, is_primary, id);
CREATE INDEX idx_logs_created ON activity_logs (created_at, id);
CREATE INDEX idx_attempts_user_time ON login_attempts (username, attempted_at);
CREATE INDEX idx_attempts_ip_time ON login_attempts (ip, attempted_at);
