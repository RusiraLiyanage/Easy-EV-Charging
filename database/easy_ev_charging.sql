CREATE DATABASE IF NOT EXISTS easy_ev_charging;
USE easy_ev_charging;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  type ENUM('user', 'admin') NOT NULL DEFAULT 'user'
);

CREATE TABLE IF NOT EXISTS locations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  description VARCHAR(255) NOT NULL,
  station_count INT NOT NULL,
  cost_per_hour DECIMAL(10,2) NOT NULL
);

CREATE TABLE IF NOT EXISTS charging_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  location_id INT NOT NULL,
  check_in DATETIME NOT NULL,
  check_out DATETIME NULL,
  total_cost DECIMAL(10,2) NULL,
  CONSTRAINT fk_charging_logs_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE,
  CONSTRAINT fk_charging_logs_location
    FOREIGN KEY (location_id) REFERENCES locations(id)
    ON DELETE CASCADE
);

INSERT INTO locations (id, description, station_count, cost_per_hour) VALUES
  (1, 'Figtree Grove Station', 5, 20.00),
  (2, 'Wollongong Central Mall Station', 10, 15.03),
  (3, 'Kringila Gas Station', 1, 30.00),
  (4, 'Port Kembla High Gass', 10, 23.00),
  (5, 'New Station', 5, 35.00)
ON DUPLICATE KEY UPDATE
  description = VALUES(description),
  station_count = VALUES(station_count),
  cost_per_hour = VALUES(cost_per_hour);
