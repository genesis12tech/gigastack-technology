-- Separate database for Pest (apps/cms/phpunit.xml uses DB_DATABASE=testing). Parallel runs
-- (php artisan test --parallel, ADR-0005) create one database per worker, testing_test_<n>, so the
-- app user may create and use any database whose name starts with "testing".
CREATE DATABASE IF NOT EXISTS testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON `testing%`.* TO 'gigastack'@'%';
FLUSH PRIVILEGES;
