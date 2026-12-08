-- Separate database for Pest (apps/cms/phpunit.xml uses DB_DATABASE=testing).
CREATE DATABASE IF NOT EXISTS testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON testing.* TO 'gigastack'@'%';
FLUSH PRIVILEGES;
