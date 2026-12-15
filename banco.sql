-- Execute com: sudo mysql < banco.sql
CREATE DATABASE IF NOT EXISTS cadastro_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- TROQUE a senha abaixo (e use a mesma no index.php)
CREATE USER IF NOT EXISTS 'cadastro_user'@'localhost' IDENTIFIED BY 'SenhaForte@123';
GRANT SELECT, INSERT, UPDATE, DELETE ON cadastro_db.* TO 'cadastro_user'@'localhost';
FLUSH PRIVILEGES;

USE cadastro_db;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  telefone VARCHAR(20) DEFAULT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
