USE questify;
CREATE TABLE IF NOT EXISTS task_quest_details(
  task_id INT UNSIGNED PRIMARY KEY,
  source_title VARCHAR(150) NOT NULL,
  source_notes TEXT NULL,
  theme VARCHAR(40) NOT NULL,
  objectives_json TEXT NOT NULL,
  completion_message VARCHAR(255) NOT NULL,
  model_name VARCHAR(80) NOT NULL,
  generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(task_id) REFERENCES tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB;
