-- ZeroHunt database schema (MySQL / MariaDB)
-- The app runs this automatically on first launch. You can also import it in phpMyAdmin.

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  full_name VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS investigations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  title VARCHAR(255) NOT NULL,
  entity VARCHAR(100) NOT NULL,
  dataset VARCHAR(255) NOT NULL,
  status ENUM('new','running','done') NOT NULL DEFAULT 'new',
  verdict ENUM('novel','known','rejected','uncertain') NULL,
  confidence DECIMAL(4,2) NULL,
  novelty DECIMAL(4,2) NULL,
  summary TEXT NULL,
  mode VARCHAR(60) NULL,
  resolved_note TEXT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  finished_at DATETIME NULL
);

CREATE TABLE IF NOT EXISTS evidence (
  id INT AUTO_INCREMENT PRIMARY KEY,
  investigation_id INT NOT NULL,
  ev_code VARCHAR(20) NOT NULL,
  ts DATETIME NOT NULL,
  source VARCHAR(30) NOT NULL,
  host VARCHAR(100) NOT NULL,
  user_name VARCHAR(100) NOT NULL,
  event VARCHAR(255) NOT NULL,
  detail TEXT NOT NULL,
  tags VARCHAR(255) NOT NULL DEFAULT '',
  linked VARCHAR(255) NOT NULL DEFAULT '',
  INDEX (investigation_id),
  FOREIGN KEY (investigation_id) REFERENCES investigations(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS agent_steps (
  id INT AUTO_INCREMENT PRIMARY KEY,
  investigation_id INT NOT NULL,
  step_no INT NOT NULL,
  agent VARCHAR(60) NOT NULL,
  output TEXT NOT NULL,
  refs VARCHAR(255) NOT NULL DEFAULT '',
  extra MEDIUMTEXT NULL,
  prompt MEDIUMTEXT NULL,
  mode VARCHAR(60) NOT NULL,
  duration_ms INT NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY one_step (investigation_id, step_no),
  FOREIGN KEY (investigation_id) REFERENCES investigations(id) ON DELETE CASCADE
);

-- Knowledge base used for retrieval (MITRE ATT&CK techniques)
CREATE TABLE IF NOT EXISTS knowledge (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ref VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  tactic VARCHAR(80) NOT NULL,
  description TEXT NOT NULL,
  weight DECIMAL(4,2) NOT NULL DEFAULT 0.50,
  embedding MEDIUMTEXT NULL,
  embed_model VARCHAR(60) NULL
);

-- Investigation memory: every finished case, kept for future retrieval
CREATE TABLE IF NOT EXISTS memory (
  id INT AUTO_INCREMENT PRIMARY KEY,
  investigation_id INT NULL,
  code VARCHAR(20) NOT NULL,
  kind ENUM('validated','rejected','uncertain') NOT NULL,
  title VARCHAR(255) NOT NULL,
  pattern TEXT NOT NULL,
  entity VARCHAR(100) NOT NULL,
  reuse_count INT NOT NULL DEFAULT 0,
  embedding MEDIUMTEXT NULL,
  embed_model VARCHAR(60) NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Novelty score history per entity (behavioral novelty trajectory)
CREATE TABLE IF NOT EXISTS novelty_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  entity VARCHAR(100) NOT NULL,
  code VARCHAR(20) NOT NULL,
  score DECIMAL(4,2) NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX (entity)
);

CREATE TABLE IF NOT EXISTS pii_scans (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kind ENUM('text','image') NOT NULL,
  file_name VARCHAR(255) NULL,
  findings TEXT NOT NULL,
  found_count INT NOT NULL,
  risk_score DECIMAL(5,2) NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS alerts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  level ENUM('high','medium','info') NOT NULL,
  message VARCHAR(255) NOT NULL,
  link VARCHAR(255) NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
