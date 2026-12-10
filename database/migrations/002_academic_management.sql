-- PSDA 002 : gestion académique et institutionnelle.
-- Fait évoluer le schéma existant sans rien supprimer : nouvelles tables, colonnes ajoutées,
-- statuts étendus (les valeurs "draft" et "published" déjà enregistrées restent valides).
SET NAMES utf8mb4;

-- Workflow commun : brouillon, en préparation, en attente de validation, validé, publié, archivé.
ALTER TABLE courses
  MODIFY department ENUM('security','protocol','joint','general') NOT NULL DEFAULT 'joint',
  MODIFY status ENUM('draft','preparing','pending','validated','published','archived') NOT NULL DEFAULT 'draft',
  ADD description MEDIUMTEXT NULL AFTER summary,
  ADD objectives TEXT NULL AFTER description,
  ADD target_audience TEXT NULL AFTER objectives,
  ADD admission_requirements TEXT NULL AFTER target_audience,
  ADD prerequisites TEXT NULL AFTER admission_requirements,
  ADD skills TEXT NULL AFTER prerequisites,
  ADD programme MEDIUMTEXT NULL AFTER skills,
  ADD total_hours SMALLINT UNSIGNED NULL AFTER duration_months,
  ADD starts_on DATE NULL AFTER total_hours,
  ADD ends_on DATE NULL AFTER starts_on,
  ADD lead_user_id INT UNSIGNED NULL AFTER ends_on,
  ADD is_demo TINYINT(1) NOT NULL DEFAULT 0,
  ADD created_by INT UNSIGNED NULL,
  ADD CONSTRAINT fk_course_lead FOREIGN KEY (lead_user_id) REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE course_trainers (
  course_id INT UNSIGNED NOT NULL,
  trainer_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (course_id, trainer_id),
  CONSTRAINT fk_ct_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  CONSTRAINT fk_ct_trainer FOREIGN KEY (trainer_id) REFERENCES trainers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Parcours pédagogiques et unités d'enseignement d'une formation.
CREATE TABLE tracks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id INT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  description TEXT NULL,
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  KEY idx_tracks_course (course_id, position),
  CONSTRAINT fk_track_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE teaching_units (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id INT UNSIGNED NOT NULL,
  track_id INT UNSIGNED NULL,
  code VARCHAR(30) NULL,
  title VARCHAR(190) NOT NULL,
  description TEXT NULL,
  hours SMALLINT UNSIGNED NULL,
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  KEY idx_units_course (course_id, position),
  CONSTRAINT fk_unit_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  CONSTRAINT fk_unit_track FOREIGN KEY (track_id) REFERENCES tracks(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE modules
  MODIFY department ENUM('security','protocol','general') NOT NULL,
  MODIFY status ENUM('draft','preparing','pending','validated','published','archived') NOT NULL DEFAULT 'draft',
  ADD unit_id INT UNSIGNED NULL AFTER trainer_id,
  ADD is_demo TINYINT(1) NOT NULL DEFAULT 0,
  ADD created_by INT UNSIGNED NULL,
  ADD CONSTRAINT fk_module_unit FOREIGN KEY (unit_id) REFERENCES teaching_units(id) ON DELETE SET NULL;

CREATE TABLE module_trainers (
  module_id INT UNSIGNED NOT NULL,
  trainer_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (module_id, trainer_id),
  CONSTRAINT fk_mt_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE,
  CONSTRAINT fk_mt_trainer FOREIGN KEY (trainer_id) REFERENCES trainers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chapitres : regroupent les leçons d'un module dans l'ordre pédagogique.
CREATE TABLE chapters (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_id INT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  summary TEXT NULL,
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('draft','preparing','pending','validated','published','archived') NOT NULL DEFAULT 'draft',
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  KEY idx_chapters_module (module_id, position),
  CONSTRAINT fk_chapter_module FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE lessons
  MODIFY status ENUM('draft','preparing','pending','validated','published','archived') NOT NULL DEFAULT 'draft',
  ADD chapter_id INT UNSIGNED NULL AFTER module_id,
  ADD kind ENUM('lesson','practical','case_study') NOT NULL DEFAULT 'lesson' AFTER title,
  ADD is_demo TINYINT(1) NOT NULL DEFAULT 0,
  ADD created_by INT UNSIGNED NULL,
  ADD CONSTRAINT fk_lesson_chapter FOREIGN KEY (chapter_id) REFERENCES chapters(id) ON DELETE SET NULL;

-- Documents pédagogiques, ressources complémentaires, liens et images rattachés à un contenu.
CREATE TABLE resources (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_type ENUM('course','module','chapter','lesson','session','assessment') NOT NULL,
  owner_id INT UNSIGNED NOT NULL,
  kind ENUM('document','resource','link','image') NOT NULL DEFAULT 'document',
  title VARCHAR(190) NOT NULL,
  description VARCHAR(500) NULL,
  file_path VARCHAR(255) NULL,
  original_name VARCHAR(190) NULL,
  mime VARCHAR(100) NULL,
  size INT UNSIGNED NULL,
  url VARCHAR(500) NULL,
  is_downloadable TINYINT(1) NOT NULL DEFAULT 1,
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  KEY idx_resources_owner (owner_type, owner_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Historique des modifications et des décisions de validation.
CREATE TABLE content_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entity_type VARCHAR(30) NOT NULL,
  entity_id INT UNSIGNED NOT NULL,
  action VARCHAR(40) NOT NULL,
  from_status VARCHAR(20) NULL,
  to_status VARCHAR(20) NULL,
  comment TEXT NULL,
  snapshot JSON NULL,
  user_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  KEY idx_history_entity (entity_type, entity_id, id),
  CONSTRAINT fk_history_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Évaluations : nature, calendrier d'ouverture, barème, questions ouvertes et correction manuelle.
ALTER TABLE assessments
  MODIFY status ENUM('draft','preparing','pending','validated','published','archived') NOT NULL DEFAULT 'draft',
  ADD kind ENUM('quiz','open','case_study','practical','midterm','final') NOT NULL DEFAULT 'quiz' AFTER title,
  ADD grading_scale SMALLINT UNSIGNED NOT NULL DEFAULT 20 AFTER pass_mark,
  ADD opens_at DATETIME NULL AFTER max_attempts,
  ADD closes_at DATETIME NULL AFTER opens_at,
  ADD is_demo TINYINT(1) NOT NULL DEFAULT 0,
  ADD created_by INT UNSIGNED NULL,
  ADD updated_at DATETIME NULL;

ALTER TABLE questions
  MODIFY type ENUM('single','multiple','open','practical') NOT NULL DEFAULT 'single',
  MODIFY points SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  ADD guidance TEXT NULL AFTER explanation;

ALTER TABLE results
  ADD status ENUM('graded','pending_review') NOT NULL DEFAULT 'graded' AFTER passed,
  ADD feedback TEXT NULL AFTER responses,
  ADD grader_id INT UNSIGNED NULL,
  ADD graded_at DATETIME NULL,
  ADD CONSTRAINT fk_res_grader FOREIGN KEY (grader_id) REFERENCES users(id) ON DELETE SET NULL;

-- Séances : nouveaux types, visioconférence, consignes, report et annulation.
ALTER TABLE course_sessions
  MODIFY kind ENUM('lecture','workshop','exercise','exam','ceremony','in_person','online','practical','conference','seminar') NOT NULL DEFAULT 'in_person';
UPDATE course_sessions SET kind = CASE kind WHEN 'lecture' THEN 'in_person' WHEN 'exercise' THEN 'practical' WHEN 'ceremony' THEN 'seminar' ELSE kind END;
ALTER TABLE course_sessions
  MODIFY kind ENUM('in_person','online','practical','workshop','conference','seminar','exam') NOT NULL DEFAULT 'in_person',
  MODIFY location VARCHAR(190) NULL,
  ADD video_url VARCHAR(500) NULL AFTER location,
  ADD instructions TEXT NULL AFTER video_url,
  ADD status ENUM('scheduled','postponed','cancelled') NOT NULL DEFAULT 'scheduled' AFTER instructions,
  ADD status_note VARCHAR(255) NULL AFTER status,
  ADD is_demo TINYINT(1) NOT NULL DEFAULT 0,
  ADD created_by INT UNSIGNED NULL,
  ADD updated_at DATETIME NULL;

-- Formateurs : fiche professionnelle complète et statuts.
ALTER TABLE trainers
  MODIFY status ENUM('active','inactive','pending','suspended','former') NOT NULL DEFAULT 'active';
UPDATE trainers SET status = 'suspended' WHERE status = 'inactive';
ALTER TABLE trainers
  MODIFY status ENUM('active','pending','suspended','former') NOT NULL DEFAULT 'pending',
  ADD slug VARCHAR(140) NULL UNIQUE AFTER trainer_number,
  ADD photo_path VARCHAR(255) NULL,
  ADD cv_path VARCHAR(255) NULL,
  ADD diplomas TEXT NULL,
  ADD certifications TEXT NULL,
  ADD experience TEXT NULL,
  ADD country VARCHAR(80) NULL,
  ADD pro_email VARCHAR(190) NULL,
  ADD pro_phone VARCHAR(30) NULL,
  ADD languages VARCHAR(190) NULL,
  ADD availability TEXT NULL,
  ADD is_public TINYINT(1) NOT NULL DEFAULT 0,
  ADD is_demo TINYINT(1) NOT NULL DEFAULT 0,
  ADD updated_at DATETIME NULL;

-- Personnel administratif et institutionnel : jamais publié.
CREATE TABLE staff_members (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL UNIQUE,
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  photo_path VARCHAR(255) NULL,
  position VARCHAR(160) NOT NULL,
  department ENUM('general_direction','academic_direction','pedagogical_direction','administration','finance','admissions','human_resources','it','general_secretariat','communication') NOT NULL,
  responsibilities TEXT NULL,
  pro_email VARCHAR(190) NULL,
  pro_phone VARCHAR(30) NULL,
  started_on DATE NULL,
  status ENUM('active','pending','suspended','former') NOT NULL DEFAULT 'active',
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  KEY idx_staff_department (department, status),
  CONSTRAINT fk_staff_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE users ADD is_demo TINYINT(1) NOT NULL DEFAULT 0;

-- Marquage des données de démonstration existantes : programme d'exemple livré avec la plateforme
-- et comptes du domaine demo.psda.local. Rien n'est supprimé.
UPDATE courses SET is_demo = 1 WHERE slug IN ('cycle-integre','presidential-security','diplomatic-protocol');
UPDATE modules SET is_demo = 1 WHERE slug IN ('protection-rapprochee','securite-presidentielle-institutionnelle','protocole-presidentiel','protocole-diplomatique','intelligence-analyse-menaces','gestion-operations-securite');
UPDATE lessons SET is_demo = 1 WHERE module_id IN (SELECT id FROM modules WHERE is_demo = 1);
UPDATE assessments SET is_demo = 1 WHERE module_id IN (SELECT id FROM modules WHERE is_demo = 1);
UPDATE course_sessions SET is_demo = 1 WHERE course_id IN (SELECT id FROM courses WHERE is_demo = 1);
UPDATE users SET is_demo = 1 WHERE email LIKE '%@demo.psda.local';
UPDATE trainers SET is_demo = 1 WHERE user_id IN (SELECT id FROM users WHERE is_demo = 1);
UPDATE trainers SET is_public = 0 WHERE is_demo = 1;
INSERT INTO settings (`key`, `value`, updated_at) VALUES ('demo_public', IF((SELECT COUNT(*) FROM courses WHERE is_demo = 1) > 0, '1', '0'), UTC_TIMESTAMP())
  ON DUPLICATE KEY UPDATE `key` = `key`
