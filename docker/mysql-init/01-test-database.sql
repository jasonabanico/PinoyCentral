-- The test suite uses its own database (see src/Server/phpunit.xml).
CREATE DATABASE IF NOT EXISTS pinoycentral_test;
GRANT ALL ON pinoycentral_test.* TO 'pinoy'@'%';
