-- The databases of a developer's computer and of the automated checks: one for the site and one for the tests.
CREATE DATABASE IF NOT EXISTS integrando;
CREATE DATABASE IF NOT EXISTS integrando_test;
CREATE USER IF NOT EXISTS 'integrando'@'%' IDENTIFIED BY 'integrando';
GRANT ALL ON `integrando%`.* TO 'integrando'@'%';
