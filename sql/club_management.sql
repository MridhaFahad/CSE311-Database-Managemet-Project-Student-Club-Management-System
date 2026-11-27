-- Fresh installation. Import once into a new MySQL/MariaDB database.
CREATE DATABASE IF NOT EXISTS club_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE club_management;
CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 student_id VARCHAR(40) NOT NULL UNIQUE,
 name VARCHAR(150) NOT NULL,
 email VARCHAR(254) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 is_admin TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS clubs (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS club_leads (
 club_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL,
 PRIMARY KEY (club_id,user_id), FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS recruitment (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, club_id INT UNSIGNED NOT NULL,
 user_id INT UNSIGNED NULL, first_name VARCHAR(80) NOT NULL, middle_name VARCHAR(80) NOT NULL DEFAULT '', last_name VARCHAR(80) NOT NULL,
 dob DATE NOT NULL, status ENUM('Pending','Selected') NOT NULL DEFAULT 'Pending',
 UNIQUE (club_id,user_id), FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS recruitment_mobile (
 recruitment_id INT UNSIGNED NOT NULL, mobile VARCHAR(20) NOT NULL,
 PRIMARY KEY (recruitment_id,mobile), FOREIGN KEY (recruitment_id) REFERENCES recruitment(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS memberships (
 club_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL,
 plan ENUM('Yearly','Half Yearly') NOT NULL,
 activity ENUM('Active','Moderate','Inactive') NOT NULL DEFAULT 'Active',
 PRIMARY KEY (club_id,user_id), FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS executives (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, club_id INT UNSIGNED NOT NULL,
 position VARCHAR(100) NOT NULL, name VARCHAR(150) NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL,
 CONSTRAINT valid_term CHECK (end_date >= start_date), UNIQUE (club_id,position,name,start_date,end_date), FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS club_events (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, club_id INT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL, event_date DATE NOT NULL,
 UNIQUE (club_id,name,event_date), FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS event_participants (
 event_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL,
 PRIMARY KEY (event_id,user_id), FOREIGN KEY (event_id) REFERENCES club_events(id) ON DELETE CASCADE,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS tasks (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, club_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL, status ENUM('pending','completed') NOT NULL DEFAULT 'pending',
 UNIQUE (club_id,user_id,name), FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
INSERT IGNORE INTO clubs (name) VALUES ('Robotics Club'),('Social Service Club'),('Game Club');
