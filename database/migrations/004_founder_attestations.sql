-- Attestations of founder status. They establish a role within the academy and never a training
-- followed: they are kept apart from training certificates and verified on the same public page.
CREATE TABLE founder_attestations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  number VARCHAR(30) NOT NULL UNIQUE,
  verification_code CHAR(12) NOT NULL UNIQUE,
  holder_name VARCHAR(170) NOT NULL,
  quality VARCHAR(40) NOT NULL,
  founded_on DATE NULL,
  signatory_name VARCHAR(160) NOT NULL,
  signatory_role VARCHAR(160) NOT NULL,
  issued_by INT UNSIGNED NULL,
  status ENUM('issued','revoked') NOT NULL DEFAULT 'issued',
  revoked_reason VARCHAR(255) NULL,
  issued_at DATETIME NOT NULL,
  revoked_at DATETIME NULL,
  CONSTRAINT fk_fa_issuer FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
