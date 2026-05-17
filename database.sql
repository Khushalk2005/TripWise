-- TripWise Database Schema (MySQL)
-- Create database first: tripwise_db

CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE trips (
  trip_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  destination VARCHAR(180) NOT NULL,
  days INT NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  persons INT NOT NULL,
  travel_mode VARCHAR(80) NOT NULL,
  estimated_budget DECIMAL(12,2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_trips_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE trip_members (
  member_id INT AUTO_INCREMENT PRIMARY KEY,
  trip_id INT NOT NULL,
  member_name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  CONSTRAINT fk_trip_members_trip FOREIGN KEY (trip_id) REFERENCES trips(trip_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE expenses (
  expense_id INT AUTO_INCREMENT PRIMARY KEY,
  trip_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  category VARCHAR(80) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  paid_by INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_expenses_trip FOREIGN KEY (trip_id) REFERENCES trips(trip_id) ON DELETE CASCADE,
  CONSTRAINT fk_expenses_paid_by FOREIGN KEY (paid_by) REFERENCES trip_members(member_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Stored split records (auto-created when expense inserted/updated)
CREATE TABLE expense_split (
  split_id INT AUTO_INCREMENT PRIMARY KEY,
  expense_id INT NOT NULL,
  member_id INT NOT NULL,
  share_amount DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_expense_split_expense FOREIGN KEY (expense_id) REFERENCES expenses(expense_id) ON DELETE CASCADE,
  CONSTRAINT fk_expense_split_member FOREIGN KEY (member_id) REFERENCES trip_members(member_id) ON DELETE CASCADE,
  UNIQUE KEY uniq_exp_member (expense_id, member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE itinerary (
  itinerary_id INT AUTO_INCREMENT PRIMARY KEY,
  trip_id INT NOT NULL,
  day_number INT NOT NULL,
  activity VARCHAR(200) NOT NULL,
  location VARCHAR(200) NOT NULL,
  notes TEXT,
  estimated_cost DECIMAL(12,2) DEFAULT 0,
  CONSTRAINT fk_itinerary_trip FOREIGN KEY (trip_id) REFERENCES trips(trip_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE trip_schedule (
  schedule_id INT AUTO_INCREMENT PRIMARY KEY,
  trip_id INT NOT NULL,
  activity VARCHAR(220) NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  CONSTRAINT fk_trip_schedule_trip FOREIGN KEY (trip_id) REFERENCES trips(trip_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE location_tracking (
  location_id INT AUTO_INCREMENT PRIMARY KEY,
  trip_id INT NOT NULL,
  member_id INT NOT NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_location_trip FOREIGN KEY (trip_id) REFERENCES trips(trip_id) ON DELETE CASCADE,
  CONSTRAINT fk_location_member FOREIGN KEY (member_id) REFERENCES trip_members(member_id) ON DELETE CASCADE,
  UNIQUE KEY uniq_trip_member (trip_id, member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

