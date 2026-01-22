CREATE DATABASE IF NOT EXISTS event_db;
USE event_db;

-- Users Table (Admin, Organizer, Participant)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'organizer', 'participant') DEFAULT 'participant',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Events Table
CREATE TABLE events (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    venue VARCHAR(255),
    event_date DATE,
    event_time TIME,
    organizer_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organizer_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Registrations Table
CREATE TABLE registrations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    event_id INT,
    participant_id INT,
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Confirmed', 'Pending', 'Cancelled') DEFAULT 'Confirmed',
    payment_status ENUM('Paid', 'Unpaid') DEFAULT 'Unpaid',
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (participant_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert Users (Passwords should be hashed in production using password_hash())
INSERT INTO `users` (`full_name`, `email`, `username`, `password`, `role`) VALUES 
('System Admin', 'admin@event.com', 'admin', 'admin123', 'admin'),
('Event Organizer', 'organizer@event.com', 'organizer01', 'org123', 'organizer'),
('John Doe', 'john@gmail.com', 'johndoe', 'user123', 'participant');

-- Insert Initial Events
INSERT INTO `events` (`title`, `description`, `venue`, `event_date`, `event_time`, `organizer_id`) VALUES 
('Tech Conference 2026', 'A global gathering of tech enthusiasts.', 'Grand Hall, Mogadishu', '2026-05-15', '09:00:00', 2),
('Music Festival', 'Live performances from local artists.', 'City Park', '2026-06-20', '18:00:00', 2);

-- Insert Registrations (Linking participants to events)
INSERT INTO `registrations` (`event_id`, `participant_id`, `status`, `payment_status`) VALUES 
(1, 3, 'Confirmed', 'Paid'),
(2, 3, 'Pending', 'Unpaid');