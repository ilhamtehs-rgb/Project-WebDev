-- Jalankan query ini di MySQL
USE db_inventaris_sekolah;

CREATE TABLE IF NOT EXISTS users (
  id         INT(11)      NOT NULL AUTO_INCREMENT,
  nama       VARCHAR(100) NOT NULL,
  username   VARCHAR(50)  NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('admin','petugas') NOT NULL DEFAULT 'petugas',
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Akun default:
-- admin   / password: admin123
-- petugas / password: petugas123
INSERT INTO users (nama, username, password, role) VALUES
('Administrator', 'admin',   SHA2('admin123',   256), 'admin'),
('Petugas TU',   'petugas', SHA2('petugas123', 256), 'petugas');
