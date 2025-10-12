-- Concert & Event Tracking Database Schema
-- Drop database if exists and create new one
DROP DATABASE IF EXISTS concert_tracker;
CREATE DATABASE concert_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE concert_tracker;

-- Users table (Admin, Organizers, Attendees)
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'organizer', 'attendee') NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    organization_name VARCHAR(255) NULL,
    approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_approval_status (approval_status)
) ENGINE=InnoDB;

-- Events table
CREATE TABLE events (
    event_id INT AUTO_INCREMENT PRIMARY KEY,
    organizer_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    artist VARCHAR(255) NOT NULL,
    description TEXT,
    event_date DATE NOT NULL,
    event_time TIME NOT NULL,
    venue_name VARCHAR(255) NOT NULL,
    location VARCHAR(255) NOT NULL,
    poster_image VARCHAR(255) NULL,
    approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (organizer_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_organizer (organizer_id),
    INDEX idx_approval_status (approval_status),
    INDEX idx_event_date (event_date),
    INDEX idx_title (title),
    INDEX idx_artist (artist),
    INDEX idx_location (location)
) ENGINE=InnoDB;

-- Event Registrations table (Attendees signing up for events)
CREATE TABLE event_registrations (
    registration_id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    user_id INT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY unique_registration (event_id, user_id),
    INDEX idx_event (event_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB;

-- Insert default admin user
-- Password: admin123 (PLAIN TEXT - for demo only, NOT secure!)
INSERT INTO users (email, password, role, full_name, approval_status, is_active)
VALUES ('admin@concerttracker.com', 'admin123', 'admin', 'System Administrator', 'approved', TRUE);

-- Insert demo organizers
INSERT INTO users (email, password, role, full_name, organization_name, approval_status, is_active) VALUES
('livemusicinc@example.com', 'admin123', 'organizer', 'John Smith', 'Live Music Inc.', 'approved', TRUE),
('starproductions@example.com', 'admin123', 'organizer', 'Sarah Johnson', 'Star Productions', 'approved', TRUE),
('cityevents@example.com', 'admin123', 'organizer', 'Michael Chen', 'City Events Group', 'pending', TRUE);

-- Insert demo attendees
INSERT INTO users (email, password, role, full_name, approval_status, is_active) VALUES
('alice@example.com', 'admin123', 'attendee', 'Alice Williams', 'approved', TRUE),
('bob@example.com', 'admin123', 'attendee', 'Bob Martinez', 'approved', TRUE),
('carol@example.com', 'admin123', 'attendee', 'Carol Davis', 'approved', TRUE);

-- Insert demo events
INSERT INTO events (organizer_id, title, artist, description, event_date, event_time, venue_name, location, approval_status) VALUES
(2, 'Summer Jazz Festival 2025', 'The Blue Notes Quartet', 'An evening of smooth jazz featuring award-winning artists from around the world. Experience the finest jazz performances under the stars.', '2025-07-15', '19:00:00', 'Central Park Amphitheater', 'New York, NY', 'approved'),
(2, 'Rock Legends Concert', 'Thunder Road', 'Get ready to rock with Thunder Road! A high-energy performance featuring classic rock anthems and new hits.', '2025-08-20', '20:00:00', 'Madison Square Garden', 'New York, NY', 'approved'),
(3, 'Classical Night: Beethoven & Mozart', 'Symphony Orchestra', 'A magnificent evening celebrating classical masterpieces. The city orchestra performs timeless works by Beethoven and Mozart.', '2025-09-10', '19:30:00', 'Concert Hall Downtown', 'Boston, MA', 'approved'),
(2, 'EDM Rave Festival', 'DJ Pulse & Friends', 'The biggest electronic music festival of the year! Multiple stages, international DJs, and non-stop dancing until dawn.', '2025-10-05', '21:00:00', 'Metro Convention Center', 'Los Angeles, CA', 'approved'),
(3, 'Country Music Night', 'Nashville Stars', 'Authentic country music experience with the best artists from Nashville. Bring your boots and hat!', '2025-11-12', '18:00:00', 'Riverside Arena', 'Austin, TX', 'pending'),
(2, 'Hip Hop Block Party', 'MC Flow & The Crew', 'Urban music celebration featuring top hip hop artists, breakdancing competitions, and street art exhibitions.', '2025-12-01', '17:00:00', 'Downtown Plaza', 'Chicago, IL', 'approved');

-- Insert some demo event registrations
INSERT INTO event_registrations (event_id, user_id) VALUES
(1, 5), -- Alice registered for Summer Jazz Festival
(1, 6), -- Bob registered for Summer Jazz Festival
(2, 5), -- Alice registered for Rock Legends Concert
(2, 7), -- Carol registered for Rock Legends Concert
(3, 6), -- Bob registered for Classical Night
(4, 5), -- Alice registered for EDM Rave Festival
(4, 6), -- Bob registered for EDM Rave Festival
(4, 7); -- Carol registered for EDM Rave Festival
