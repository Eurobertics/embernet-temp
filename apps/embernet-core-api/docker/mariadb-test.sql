-- EmberNet MariaDB Init Script
-- Creates the test database alongside the main database.
-- Executed automatically by the MariaDB Docker container on first start.

CREATE DATABASE IF NOT EXISTS `embernet_test`;
GRANT ALL PRIVILEGES ON `embernet_test`.* TO 'embernet'@'%';
FLUSH PRIVILEGES;
