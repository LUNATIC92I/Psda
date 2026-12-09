-- PSDA core schema (MySQL 8 / MariaDB 10.6+)
SET NAMES utf8mb4;

CREATE TABLE roles (
  id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permissions (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(60) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  grp VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE role_permissions (
  role_id TINYINT UNSIGNED NOT NULL,
  permission_id SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id TINYINT UNSIGNED NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  phone VARCHAR(30) NULL,
  status ENUM('active','suspended','inactive') NOT NULL DEFAULT 'active',
  email_verified_at DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  deleted_at DATETIME NULL,
  KEY idx_users_role (role_id),
  KEY idx_users_status (status),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE student_profiles (
  user_id INT UNSIGNED PRIMARY KEY,
  student_number VARCHAR(20) NOT NULL UNIQUE,
  birth_date DATE NULL,
  nationality VARCHAR(80) NULL,
  country_of_residence VARCHAR(80) NULL,
  profession VARCHAR(120) NULL,
  organization VARCHAR(160) NULL,
  education_level VARCHAR(80) NULL,
  experience_years TINYINT UNSIGNED NULL,
  address VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  CONSTRAINT fk_sp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE trainers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  trainer_number VARCHAR(20) NOT NULL UNIQUE,
  title VARCHAR(120) NOT NULL,
  specialty VARCHAR(160) NOT NULL,
  bio TEXT NULL,
  can_certify TINYINT(1) NOT NULL DEFAULT 0,
  signature_name VARCHAR(160) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_trainer_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE courses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(120) NOT NULL UNIQUE,
  code VARCHAR(20) NOT NULL UNIQUE,
  title VARCHAR(190) NOT NULL,
  department ENUM('security','protocol','joint') NOT NULL,
  summary TEXT NOT NULL,
  duration_months TINYINT UNSIGNED NOT NULL,
  price_per_quarter INT UNSIGNED NOT NULL DEFAULT 360000,
  currency CHAR(3) NOT NULL DEFAULT 'XOF',
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE modules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(120) NOT NULL UNIQUE,
  number TINYINT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  department ENUM('security','protocol') NOT NULL,
  summary TEXT NOT NULL,
  objectives TEXT NOT NULL,
  skills TEXT NOT NULL,
  prerequisites TEXT NOT NULL,
  materials TEXT NOT NULL,
  evaluation TEXT NOT NULL,
  duration_hours SMALLINT UNSIGNED NOT NULL,
  duration_weeks TINYINT UNSIGNED NOT NULL,
  restricted_note VARCHAR(255) NULL,
  trainer_id INT UNSIGNED NULL,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  KEY idx_modules_status (status),
  CONSTRAINT fk_module_trainer FOREIGN KEY (trainer_id) REFERENCES trainers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE course_modules (
  course_id INT UNSIGNED NOT NULL,
  module_id INT UNSIGNED NOT NULL,
  position TINYINT UNSIGNED NOT NULL DEFAULT 0,
  is_mandatory TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (course_id, module_id),
  CONSTRAINT fk_cm_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  CONSTRAINT fk_cm_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lessons (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_id INT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  type ENUM('text','pdf','video') NOT NULL DEFAULT 'text',
  body MEDIUMTEXT NULL,
  file_path VARCHAR(255) NULL,
  video_url VARCHAR(255) NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 45,
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_restricted TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  KEY idx_lessons_module (module_id, position),
  CONSTRAINT fk_lesson_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE applications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  number VARCHAR(24) NOT NULL UNIQUE,
  user_id INT UNSIGNED NOT NULL,
  course_id INT UNSIGNED NOT NULL,
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  birth_date DATE NOT NULL,
  nationality VARCHAR(80) NOT NULL,
  country_of_residence VARCHAR(80) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  profession VARCHAR(120) NOT NULL,
  organization VARCHAR(160) NULL,
  education_level VARCHAR(80) NOT NULL,
  experience_years TINYINT UNSIGNED NOT NULL,
  experience_summary TEXT NULL,
  status ENUM('submitted','payment_pending','under_review','approved','rejected','cancelled') NOT NULL DEFAULT 'payment_pending',
  terms_accepted_at DATETIME NOT NULL,
  privacy_accepted_at DATETIME NOT NULL,
  auto_renew_consent TINYINT(1) NOT NULL DEFAULT 0,
  consent_ip VARCHAR(45) NOT NULL,
  reviewed_by INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  review_note VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  KEY idx_app_status (status),
  KEY idx_app_user (user_id),
  CONSTRAINT fk_app_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_app_course FOREIGN KEY (course_id) REFERENCES courses(id),
  CONSTRAINT fk_app_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE application_documents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  application_id INT UNSIGNED NOT NULL,
  kind ENUM('identity','cv','diploma','photo','other') NOT NULL,
  path VARCHAR(255) NOT NULL,
  original_name VARCHAR(160) NOT NULL,
  mime VARCHAR(80) NOT NULL,
  size INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_ad_app FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE enrollments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  course_id INT UNSIGNED NOT NULL,
  application_id INT UNSIGNED NULL,
  status ENUM('awaiting_payment','active','suspended','completed','cancelled') NOT NULL DEFAULT 'awaiting_payment',
  progress TINYINT UNSIGNED NOT NULL DEFAULT 0,
  started_at DATETIME NULL,
  completed_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_enrollment (user_id, course_id),
  CONSTRAINT fk_enr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_enr_course FOREIGN KEY (course_id) REFERENCES courses(id),
  CONSTRAINT fk_enr_app FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lesson_progress (
  user_id INT UNSIGNED NOT NULL,
  lesson_id INT UNSIGNED NOT NULL,
  completed_at DATETIME NOT NULL,
  PRIMARY KEY (user_id, lesson_id),
  CONSTRAINT fk_lp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_lp_lesson FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE course_sessions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id INT UNSIGNED NOT NULL,
  module_id INT UNSIGNED NULL,
  trainer_id INT UNSIGNED NULL,
  title VARCHAR(190) NOT NULL,
  kind ENUM('lecture','workshop','exercise','exam','ceremony') NOT NULL DEFAULT 'lecture',
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  location VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_sessions_course (course_id, starts_at),
  CONSTRAINT fk_cs_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  CONSTRAINT fk_cs_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE SET NULL,
  CONSTRAINT fk_cs_trainer FOREIGN KEY (trainer_id) REFERENCES trainers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Billing --------------------------------------------------------------------

CREATE TABLE subscriptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(24) NOT NULL UNIQUE,
  user_id INT UNSIGNED NOT NULL,
  enrollment_id INT UNSIGNED NOT NULL,
  amount INT UNSIGNED NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'XOF',
  interval_months TINYINT UNSIGNED NOT NULL DEFAULT 3,
  status ENUM('pending','active','past_due','suspended','cancelled','expired') NOT NULL DEFAULT 'pending',
  renewal_mode ENUM('automatic','manual') NOT NULL DEFAULT 'manual',
  auto_renew_consent_at DATETIME NULL,
  auto_renew_consent_ip VARCHAR(45) NULL,
  consent_text_version VARCHAR(20) NULL,
  current_period_start DATE NULL,
  current_period_end DATE NULL,
  next_due_date DATE NULL,
  cancel_at_period_end TINYINT(1) NOT NULL DEFAULT 0,
  cancelled_at DATETIME NULL,
  cancel_reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  KEY idx_sub_status_due (status, next_due_date),
  CONSTRAINT fk_sub_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_sub_enr FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payment_methods (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  provider VARCHAR(30) NOT NULL,
  channel ENUM('orange_money','mtn_momo','moov_money','wave','card','other') NOT NULL,
  label VARCHAR(80) NOT NULL COMMENT 'Masked display only: never a full PAN or PIN',
  provider_token_ref VARCHAR(190) NULL COMMENT 'Opaque reference issued by the provider',
  supports_recurring TINYINT(1) NOT NULL DEFAULT 0,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  KEY idx_pm_user (user_id),
  CONSTRAINT fk_pm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payment_mandates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(32) NOT NULL UNIQUE,
  user_id INT UNSIGNED NOT NULL,
  subscription_id INT UNSIGNED NOT NULL,
  payment_method_id INT UNSIGNED NULL,
  provider VARCHAR(30) NOT NULL,
  provider_mandate_ref VARCHAR(190) NULL,
  status ENUM('pending','active','revoked','expired','failed') NOT NULL DEFAULT 'pending',
  max_amount INT UNSIGNED NOT NULL,
  consent_text TEXT NOT NULL,
  consent_at DATETIME NOT NULL,
  consent_ip VARCHAR(45) NOT NULL,
  activated_at DATETIME NULL,
  revoked_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  KEY idx_mandate_sub (subscription_id, status),
  CONSTRAINT fk_md_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_md_sub FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE CASCADE,
  CONSTRAINT fk_md_pm FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subscription_installments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subscription_id INT UNSIGNED NOT NULL,
  sequence SMALLINT UNSIGNED NOT NULL,
  due_date DATE NOT NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  amount INT UNSIGNED NOT NULL,
  status ENUM('scheduled','pending','paid','failed','cancelled') NOT NULL DEFAULT 'scheduled',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_attempt_at DATETIME NULL,
  next_retry_at DATETIME NULL,
  reminder_sent_at DATETIME NULL,
  final_notice_sent_at DATETIME NULL,
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_inst_seq (subscription_id, sequence),
  KEY idx_inst_due (status, due_date),
  CONSTRAINT fk_inst_sub FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transactions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(40) NOT NULL UNIQUE,
  user_id INT UNSIGNED NOT NULL,
  subscription_id INT UNSIGNED NULL,
  installment_id INT UNSIGNED NULL,
  mandate_id INT UNSIGNED NULL,
  provider VARCHAR(30) NOT NULL,
  provider_transaction_id VARCHAR(120) NULL,
  channel VARCHAR(30) NULL,
  type ENUM('initial','renewal','manual','refund') NOT NULL,
  amount INT UNSIGNED NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'XOF',
  status ENUM('initiated','pending','succeeded','failed','cancelled','refunded') NOT NULL DEFAULT 'initiated',
  is_test TINYINT(1) NOT NULL DEFAULT 0,
  payment_url VARCHAR(500) NULL,
  failure_reason VARCHAR(255) NULL,
  provider_status VARCHAR(60) NULL,
  verified_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  KEY idx_txn_user (user_id),
  KEY idx_txn_status (status, created_at),
  KEY idx_txn_installment (installment_id),
  CONSTRAINT fk_txn_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_txn_sub FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL,
  CONSTRAINT fk_txn_inst FOREIGN KEY (installment_id) REFERENCES subscription_installments(id) ON DELETE SET NULL,
  CONSTRAINT fk_txn_mandate FOREIGN KEY (mandate_id) REFERENCES payment_mandates(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  number VARCHAR(30) NOT NULL UNIQUE,
  user_id INT UNSIGNED NOT NULL,
  subscription_id INT UNSIGNED NULL,
  installment_id INT UNSIGNED NULL,
  transaction_id INT UNSIGNED NULL,
  description VARCHAR(255) NOT NULL,
  amount INT UNSIGNED NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'XOF',
  status ENUM('issued','paid','void','refunded') NOT NULL DEFAULT 'issued',
  period_start DATE NULL,
  period_end DATE NULL,
  is_test TINYINT(1) NOT NULL DEFAULT 0,
  issued_at DATETIME NOT NULL,
  paid_at DATETIME NULL,
  KEY idx_inv_user (user_id),
  CONSTRAINT fk_inv_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_inv_sub FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL,
  CONSTRAINT fk_inv_inst FOREIGN KEY (installment_id) REFERENCES subscription_installments(id) ON DELETE SET NULL,
  CONSTRAINT fk_inv_txn FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE refunds (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  transaction_id INT UNSIGNED NOT NULL,
  amount INT UNSIGNED NOT NULL,
  reason VARCHAR(255) NOT NULL,
  status ENUM('requested','processed','rejected') NOT NULL DEFAULT 'requested',
  provider_reference VARCHAR(120) NULL,
  requested_by INT UNSIGNED NULL,
  processed_by INT UNSIGNED NULL,
  processed_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_ref_txn FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
  CONSTRAINT fk_ref_req FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_ref_proc FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payment_webhooks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  provider VARCHAR(30) NOT NULL,
  event_key CHAR(64) NOT NULL COMMENT 'sha256 of provider + payload for idempotency',
  transaction_reference VARCHAR(40) NULL,
  payload MEDIUMTEXT NOT NULL,
  signature_valid TINYINT(1) NOT NULL DEFAULT 0,
  processed TINYINT(1) NOT NULL DEFAULT 0,
  error VARCHAR(255) NULL,
  ip_address VARCHAR(45) NULL,
  received_at DATETIME NOT NULL,
  processed_at DATETIME NULL,
  UNIQUE KEY uq_webhook_event (provider, event_key),
  KEY idx_webhook_ref (transaction_reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Assessment & certification -------------------------------------------------

CREATE TABLE assessments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_id INT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  instructions TEXT NULL,
  pass_mark TINYINT UNSIGNED NOT NULL DEFAULT 70,
  duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 3,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_asm_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE questions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assessment_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  type ENUM('single','multiple') NOT NULL DEFAULT 'single',
  points TINYINT UNSIGNED NOT NULL DEFAULT 1,
  explanation TEXT NULL,
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_q_asm FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE answers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question_id INT UNSIGNED NOT NULL,
  body VARCHAR(500) NOT NULL,
  is_correct TINYINT(1) NOT NULL DEFAULT 0,
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_a_q FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE results (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  assessment_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  attempt SMALLINT UNSIGNED NOT NULL,
  score DECIMAL(6,2) NOT NULL,
  max_score DECIMAL(6,2) NOT NULL,
  percent DECIMAL(5,2) NOT NULL,
  passed TINYINT(1) NOT NULL,
  responses JSON NULL,
  started_at DATETIME NOT NULL,
  submitted_at DATETIME NOT NULL,
  UNIQUE KEY uq_result_attempt (assessment_id, user_id, attempt),
  KEY idx_results_user (user_id),
  CONSTRAINT fk_res_asm FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
  CONSTRAINT fk_res_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE certificates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  number VARCHAR(30) NOT NULL UNIQUE,
  verification_code CHAR(12) NOT NULL UNIQUE,
  user_id INT UNSIGNED NOT NULL,
  course_id INT UNSIGNED NOT NULL,
  enrollment_id INT UNSIGNED NOT NULL,
  kind ENUM('certificate','attendance') NOT NULL DEFAULT 'certificate',
  holder_name VARCHAR(170) NOT NULL,
  course_title VARCHAR(190) NOT NULL,
  final_score DECIMAL(5,2) NULL,
  validated_by INT UNSIGNED NOT NULL COMMENT 'trainers.id of the authorised signatory',
  signatory_name VARCHAR(160) NOT NULL,
  status ENUM('issued','revoked') NOT NULL DEFAULT 'issued',
  revoked_reason VARCHAR(255) NULL,
  issued_at DATETIME NOT NULL,
  revoked_at DATETIME NULL,
  UNIQUE KEY uq_cert_enrollment_kind (enrollment_id, kind),
  CONSTRAINT fk_cert_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_cert_course FOREIGN KEY (course_id) REFERENCES courses(id),
  CONSTRAINT fk_cert_enr FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE,
  CONSTRAINT fk_cert_trainer FOREIGN KEY (validated_by) REFERENCES trainers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Platform -------------------------------------------------------------------

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  type VARCHAR(40) NOT NULL,
  title VARCHAR(190) NOT NULL,
  body TEXT NOT NULL,
  link VARCHAR(255) NULL,
  emailed_at DATETIME NULL,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  KEY idx_notif_user (user_id, read_at),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(40) NULL,
  entity_id VARCHAR(40) NULL,
  meta JSON NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  KEY idx_audit_user (user_id),
  KEY idx_audit_action (action, created_at),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  succeeded TINYINT(1) NOT NULL,
  attempted_at DATETIME NOT NULL,
  KEY idx_la_email (email, attempted_at),
  KEY idx_la_ip (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_resets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
  `key` VARCHAR(80) PRIMARY KEY,
  `value` TEXT NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
