-- Optional local SQLite edition; MySQL remains the primary database.
CREATE TABLE IF NOT EXISTS users (
 id INTEGER PRIMARY KEY AUTOINCREMENT, student_id TEXT NOT NULL COLLATE NOCASE UNIQUE,
 name TEXT NOT NULL, email TEXT NOT NULL COLLATE NOCASE UNIQUE, password_hash TEXT NOT NULL,
 is_admin INTEGER NOT NULL DEFAULT 0 CHECK (is_admin IN (0,1))
);
CREATE TABLE IF NOT EXISTS clubs (
 id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL COLLATE NOCASE UNIQUE
);
CREATE TABLE IF NOT EXISTS club_leads (
 club_id INTEGER NOT NULL REFERENCES clubs(id) ON DELETE CASCADE,
 user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, PRIMARY KEY (club_id,user_id)
);
CREATE TABLE IF NOT EXISTS recruitment (
 id INTEGER PRIMARY KEY AUTOINCREMENT, club_id INTEGER NOT NULL REFERENCES clubs(id) ON DELETE CASCADE,
 user_id INTEGER REFERENCES users(id) ON DELETE SET NULL, first_name TEXT NOT NULL, middle_name TEXT NOT NULL DEFAULT '',
 last_name TEXT NOT NULL, dob TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'Pending' CHECK(status IN ('Pending','Selected')), UNIQUE(club_id,user_id)
);
CREATE TABLE IF NOT EXISTS recruitment_mobile (
 recruitment_id INTEGER NOT NULL REFERENCES recruitment(id) ON DELETE CASCADE, mobile TEXT NOT NULL,
 PRIMARY KEY(recruitment_id,mobile)
);
CREATE TABLE IF NOT EXISTS memberships (
 club_id INTEGER NOT NULL REFERENCES clubs(id) ON DELETE CASCADE, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
 plan TEXT NOT NULL CHECK(plan IN ('Yearly','Half Yearly')), activity TEXT NOT NULL DEFAULT 'Active' CHECK(activity IN ('Active','Moderate','Inactive')),
 PRIMARY KEY(club_id,user_id)
);
CREATE TABLE IF NOT EXISTS executives (
 id INTEGER PRIMARY KEY AUTOINCREMENT, club_id INTEGER NOT NULL REFERENCES clubs(id) ON DELETE CASCADE,
 position TEXT NOT NULL COLLATE NOCASE, name TEXT NOT NULL COLLATE NOCASE, start_date TEXT NOT NULL, end_date TEXT NOT NULL,
 UNIQUE(club_id,position,name,start_date,end_date), CHECK(end_date>=start_date)
);
CREATE TABLE IF NOT EXISTS club_events (
 id INTEGER PRIMARY KEY AUTOINCREMENT, club_id INTEGER NOT NULL REFERENCES clubs(id) ON DELETE CASCADE,
 name TEXT NOT NULL COLLATE NOCASE, event_date TEXT NOT NULL, UNIQUE(club_id,name,event_date)
);
CREATE TABLE IF NOT EXISTS event_participants (
 event_id INTEGER NOT NULL REFERENCES club_events(id) ON DELETE CASCADE,
 user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, PRIMARY KEY(event_id,user_id)
);
CREATE TABLE IF NOT EXISTS tasks (
 id INTEGER PRIMARY KEY AUTOINCREMENT, club_id INTEGER NOT NULL REFERENCES clubs(id) ON DELETE CASCADE,
 user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, name TEXT NOT NULL COLLATE NOCASE,
 status TEXT NOT NULL DEFAULT 'pending' CHECK(status IN ('pending','completed')), UNIQUE(club_id,user_id,name)
);
INSERT OR IGNORE INTO clubs(name) VALUES ('Robotics Club'),('Social Service Club'),('Game Club');
