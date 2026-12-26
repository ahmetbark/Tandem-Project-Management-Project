CREATE DATABASE IF NOT EXISTS group5 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE group5;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(30) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    manager_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    start_date DATE NOT NULL,
    deadline DATE NOT NULL,
    total_budget DECIMAL(10,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (manager_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS project_members (
    project_id INT NOT NULL,
    user_id INT NOT NULL,
    PRIMARY KEY (project_id, user_id),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS milestones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    target_date DATE NOT NULL,
    status ENUM('pending', 'completed') NOT NULL DEFAULT 'pending',
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    assignee_id INT DEFAULT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    deadline DATE NOT NULL,
    status ENUM('todo', 'in_progress', 'completed') NOT NULL DEFAULT 'todo',
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id, assignee_id) REFERENCES project_members(project_id, user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS deliverables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    uploader_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'approved', 'needs_revision') NOT NULL DEFAULT 'pending',
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE RESTRICT,
    FOREIGN KEY (uploader_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    recorded_by INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    expense_date DATE NOT NULL,
    category VARCHAR(80) NOT NULL,
    description TEXT NOT NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id)
) ENGINE=InnoDB;

INSERT INTO users (name, username, password_hash)
SELECT 'Demo User', 'abc', '$2y$10$f9eRiWneNpzlWqQPZD2bm.xJ7d2b35.zTXEBO3JfVhO8rtNj167pC'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username='abc');

INSERT INTO users (name, username, password_hash)
SELECT 'Ceren Ozyigit', 'ozyigit', '$2y$10$f9eRiWneNpzlWqQPZD2bm.xJ7d2b35.zTXEBO3JfVhO8rtNj167pC'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username='ozyigit');
START TRANSACTION;
SET @manager = (SELECT id FROM users WHERE username = 'abc');
SET @demo = NOT EXISTS (SELECT 1 FROM projects)
    AND NOT EXISTS (SELECT 1 FROM users WHERE username = 'member');
INSERT INTO users (name,username,password_hash)
SELECT 'Demo Member','member','$2y$10$AdAn0/cgwItN1t8puEwfwOue50pROoCJ86remKlx7IHuXmMOeh0U.' WHERE @demo;
SET @member = LAST_INSERT_ID();
INSERT INTO projects (manager_id,name,description,start_date,deadline,total_budget)
SELECT @manager,'Campus Film Night','Organize a screening for students.',CURDATE()-INTERVAL 7 DAY,CURDATE()+INTERVAL 14 DAY,10000 WHERE @demo;
SET @project = LAST_INSERT_ID();
INSERT INTO project_members SELECT @project,@manager WHERE @demo;
INSERT INTO project_members SELECT @project,@member WHERE @demo;
SET @ozyigit = (SELECT id FROM users WHERE username = 'ozyigit');
INSERT INTO project_members SELECT @project,@ozyigit WHERE @demo;
INSERT INTO milestones (project_id,title,target_date,status)
SELECT @project,'Venue confirmed',CURDATE()-INTERVAL 3 DAY,'completed' WHERE @demo
UNION ALL SELECT @project,'Opening night',CURDATE()+INTERVAL 14 DAY,'pending' WHERE @demo;
INSERT INTO tasks (project_id,assignee_id,title,description,deadline,status)
SELECT @project,@manager,'Book auditorium','',CURDATE()-INTERVAL 3 DAY,'completed' WHERE @demo
UNION ALL SELECT @project,@member,'Design poster','',CURDATE()+INTERVAL 3 DAY,'in_progress' WHERE @demo
UNION ALL SELECT @project,@manager,'Confirm projector','',CURDATE()-INTERVAL 1 DAY,'todo' WHERE @demo;
INSERT INTO expenses (project_id,recorded_by,title,amount,expense_date,category,description)
SELECT @project,@manager,'Venue deposit',3000,CURDATE()-INTERVAL 3 DAY,'Services','' WHERE @demo
UNION ALL SELECT @project,@member,'Microphone rental',500,CURDATE(),'Equipment','' WHERE @demo;
COMMIT;
