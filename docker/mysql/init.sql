-- Base de datos aislada para la suite de tests (nunca datos reales).
CREATE DATABASE IF NOT EXISTS cpp_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON cpp_testing.* TO 'cpp'@'%';
FLUSH PRIVILEGES;
