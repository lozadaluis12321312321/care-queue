-- CareQueue: Digital Clinic Appointment, Queue, and Patient Service Management System
CREATE DATABASE IF NOT EXISTS carequeue CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE carequeue;

DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS queue_entries;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS doctor_schedules;
DROP TABLE IF EXISTS doctors;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  role ENUM('patient','staff','admin') NOT NULL DEFAULT 'patient',
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  phone VARCHAR(30) DEFAULT NULL,
  birthdate DATE DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE services (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  duration_minutes INT NOT NULL DEFAULT 15,
  queue_prefix CHAR(1) NOT NULL DEFAULT 'A',
  is_active TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE doctors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  specialty VARCHAR(100) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE doctor_schedules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT NOT NULL,
  day_of_week TINYINT NOT NULL COMMENT '0=Sunday .. 6=Saturday',
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);

CREATE TABLE appointments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  service_id INT NOT NULL,
  doctor_id INT DEFAULT NULL,
  appointment_date DATE NOT NULL,
  appointment_time TIME NOT NULL,
  status ENUM('pending','confirmed','in_progress','completed','cancelled','no_show','rescheduled') NOT NULL DEFAULT 'pending',
  notes VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (service_id) REFERENCES services(id),
  FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL
);

CREATE TABLE queue_entries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  queue_date DATE NOT NULL,
  queue_number VARCHAR(10) NOT NULL,
  sequence_no INT NOT NULL,
  patient_id INT DEFAULT NULL,
  walkin_name VARCHAR(120) DEFAULT NULL,
  walkin_phone VARCHAR(30) DEFAULT NULL,
  service_id INT NOT NULL,
  appointment_id INT DEFAULT NULL,
  source ENUM('appointment','online','walkin') NOT NULL DEFAULT 'online',
  status ENUM('waiting','called','serving','done','skipped','cancelled') NOT NULL DEFAULT 'waiting',
  joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  called_at TIMESTAMP NULL DEFAULT NULL,
  completed_at TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (service_id) REFERENCES services(id),
  FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
  UNIQUE KEY uq_queue (queue_date, queue_number)
);

CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type ENUM('reminder','queue','status','info') NOT NULL DEFAULT 'info',
  title VARCHAR(120) NOT NULL,
  message VARCHAR(255) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Seed data (all demo passwords are: password123)
SET @pw = '$2y$10$F8IzbwGl9BddLbac5.cpr.QkgyzF5y3C9oh7uTTlj3RIxLZJ6hvlu';

INSERT INTO users (role, full_name, email, phone, birthdate, address, password_hash) VALUES
('admin',   'Dr. Maria Santos',    'admin@carequeue.ph',   '09171234567', '1980-04-12', 'Quezon City',     @pw),
('staff',   'Ana Reyes',           'staff@carequeue.ph',   '09181234567', '1995-08-21', 'Quezon City',     @pw),
('patient', 'Juan Dela Cruz',      'juan@example.com',     '09191234567', '1992-01-15', 'Caloocan City',   @pw),
('patient', 'Maria Clara Lopez',   'maria@example.com',    '09201234567', '1988-06-30', 'Manila',          @pw),
('patient', 'Jose Rizal Garcia',   'jose@example.com',     '09211234567', '2000-12-05', 'Pasig City',      @pw),
('patient', 'Andres Bonifacio Tan','andres@example.com',   '09221234567', '1975-11-30', 'Makati City',     @pw);

INSERT INTO services (name, description, duration_minutes, queue_prefix) VALUES
('General Consultation', 'Check-up and consultation with a general physician', 15, 'A'),
('Pediatrics', 'Consultation for infants, children, and adolescents', 20, 'B'),
('Dental Check-up', 'Oral examination and cleaning', 30, 'C'),
('Laboratory Test', 'Blood test, urinalysis, and other lab services', 10, 'D'),
('Vaccination', 'Immunization and vaccine administration', 10, 'E');

INSERT INTO doctors (full_name, specialty) VALUES
('Dr. Maria Santos', 'General Medicine'),
('Dr. Ramon Villanueva', 'Pediatrics'),
('Dr. Liza Fernandez', 'Dentistry');

-- Mon-Sat 8:00-17:00 for all doctors (Sunday closed)
INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time)
SELECT d.id, dow.n, '08:00:00', '17:00:00'
FROM doctors d
CROSS JOIN (SELECT 1 n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6) dow;

-- Sample appointments (past, today, future)
INSERT INTO appointments (patient_id, service_id, doctor_id, appointment_date, appointment_time, status, notes) VALUES
(3, 1, 1, DATE_SUB(CURDATE(), INTERVAL 30 DAY), '09:00:00', 'completed', 'Follow-up on blood pressure'),
(3, 4, NULL, DATE_SUB(CURDATE(), INTERVAL 14 DAY), '10:00:00', 'completed', 'CBC and urinalysis'),
(4, 2, 2, DATE_SUB(CURDATE(), INTERVAL 7 DAY), '14:00:00', 'completed', NULL),
(5, 3, 3, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '11:00:00', 'cancelled', 'Patient unavailable'),
(3, 1, 1, CURDATE(), '09:00:00', 'confirmed', 'Routine check-up'),
(4, 2, 2, CURDATE(), '09:30:00', 'confirmed', NULL),
(5, 3, 3, CURDATE(), '10:00:00', 'pending', 'Tooth pain'),
(6, 1, 1, CURDATE(), '10:30:00', 'confirmed', NULL),
(3, 5, NULL, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '13:00:00', 'confirmed', 'Flu vaccine'),
(4, 1, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '15:00:00', 'pending', NULL);

-- Today's queue
INSERT INTO queue_entries (queue_date, queue_number, sequence_no, patient_id, service_id, appointment_id, source, status, called_at, completed_at) VALUES
(CURDATE(), 'A001', 1, 3, 1, 5, 'appointment', 'done', NOW(), NOW()),
(CURDATE(), 'B001', 2, 4, 2, 6, 'appointment', 'serving', NOW(), NULL),
(CURDATE(), 'C001', 3, 5, 3, 7, 'appointment', 'waiting', NULL, NULL),
(CURDATE(), 'A002', 4, 6, 1, 8, 'appointment', 'waiting', NULL, NULL);
INSERT INTO queue_entries (queue_date, queue_number, sequence_no, walkin_name, walkin_phone, service_id, source, status) VALUES
(CURDATE(), 'A003', 5, 'Pedro Penduko', '09301234567', 1, 'walkin', 'waiting'),
(CURDATE(), 'D001', 6, 'Lea Salonga', '09311234567', 4, 'walkin', 'waiting');

INSERT INTO notifications (user_id, type, title, message) VALUES
(3, 'reminder', 'Appointment Reminder', 'You have a General Consultation appointment today at 09:00 AM.'),
(3, 'queue', 'Queue Number Issued', 'Your queue number for today is A001.'),
(4, 'reminder', 'Appointment Reminder', 'You have a Pediatrics appointment today at 09:30 AM.'),
(4, 'queue', 'You are being served', 'Queue B001 is now being served. Please proceed to the consultation room.');
