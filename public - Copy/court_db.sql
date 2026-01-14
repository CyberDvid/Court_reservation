
SET foreign_key_checks = 0;


DROP TABLE IF EXISTS `events`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `courts`;
DROP TABLE IF EXISTS `users`;

SET foreign_key_checks = 1;


-- Users Table

CREATE TABLE IF NOT EXISTS `users` (
    id INT(11) NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100) DEFAULT NULL,
    last_name VARCHAR(100) NOT NULL,
    contact_number VARCHAR(15) DEFAULT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    user_type ENUM('admin', 'user') DEFAULT 'user',
    status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Sample users
INSERT INTO `users` (`first_name`, `middle_name`, `last_name`, `contact_number`, `username`, `password`, `user_type`, `status`)
VALUES
('John', 'Nambatac', 'Casinillo', '09350336101', 'devs', '$2y$10$sCJb6f2hsl0E/EDEqlixn.Ol3ilsKMyVO1V9yThcQqR.', 'user', 'Approved'),
('Admin', '', 'User', '09123456789', 'admin', '$2y$10$wQH9UhCp/BVuoIkn2Ml.M.FMXvb2hDKEtUsZgctOL6C4lRiM.VWz2', 'admin', 'Approved');


-- Courts Table
CREATE TABLE IF NOT EXISTS `courts` (
    id INT(11) NOT NULL AUTO_INCREMENT,
    court_name VARCHAR(100) NOT NULL UNIQUE,
    status ENUM('Available', 'Under Maintenance') DEFAULT 'Available',
    open_time TIME DEFAULT '13:00:00',
    close_time TIME DEFAULT '23:59:59',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- courts
INSERT INTO `courts` (`court_name`, `status`) VALUES 
('Court 1', 'Available'), 
('Court 2', 'Available'), 
('Court 3', 'Under Maintenance'), 
('Court 4', 'Available');


-- Bookings Table

CREATE TABLE IF NOT EXISTS `bookings` (
    id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    court_id INT(11) NOT NULL,
    fullname VARCHAR(255) NOT NULL,
    contact_number VARCHAR(15) NOT NULL,
    date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    hours INT NOT NULL,
    players INT NOT NULL,
    payment_method ENUM('GCash', 'Onsite') NOT NULL,
    reference_no VARCHAR(100) DEFAULT NULL,
    total_payment DECIMAL(10, 2) NOT NULL,
    status ENUM('Pending', 'Confirmed', 'Cancelled') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`court_id`) REFERENCES `courts`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


INSERT INTO `bookings` (`user_id`, `court_id`, `fullname`, `contact_number`, `date`, `start_time`, `end_time`, `hours`, `players`, `payment_method`, `reference_no`, `total_payment`, `status`)
VALUES
(1, 1, 'John Casinillo', '09350336101', '2025-03-15', '14:00:00', '16:00:00', 2, 4, 'GCash', 'GC123456', 300.00, 'Confirmed');


-- Payments Table

CREATE TABLE IF NOT EXISTS `payments` (
    id INT(11) NOT NULL AUTO_INCREMENT,
    booking_id INT(11) NOT NULL,
    user_id INT(11) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('GCash', 'Onsite') NOT NULL,
    reference_no VARCHAR(100) DEFAULT NULL,
    status ENUM('Pending', 'Confirmed', 'Rejected') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


INSERT INTO `payments` (`booking_id`, `user_id`, `amount`, `payment_method`, `reference_no`, `status`)
VALUES
(1, 1, 300.00, 'GCash', 'GC123456', 'Confirmed');


-- Notifications Table

CREATE TABLE IF NOT EXISTS `notifications` (
    id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('Read', 'Unread') DEFAULT 'Unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Reviews Table

CREATE TABLE IF NOT EXISTS `reviews` (
    id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    court_id INT(11) NOT NULL,
    booking_id INT(11) NOT NULL,
    rating TINYINT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`court_id`) REFERENCES `courts`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
    UNIQUE KEY unique_review_per_booking (`user_id`, `booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



--Events Table

CREATE TABLE IF NOT EXISTS `events` (
    id INT(11) NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    event_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    type VARCHAR(100) NOT NULL,
    status ENUM('Pending','Approved','Cancelled') DEFAULT 'Pending',
    description TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Event Participants Table
CREATE TABLE IF NOT EXISTS `event_participants` (
    id INT(11) NOT NULL AUTO_INCREMENT,
    event_id INT(11) NOT NULL,
    user_id INT(11) NOT NULL,
    contact_number VARCHAR(15) NOT NULL,
    category VARCHAR(100) DEFAULT NULL,
    entry_type VARCHAR(50) DEFAULT NULL,
    team_name VARCHAR(100) DEFAULT NULL,
    status ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    play_type VARCHAR(50) DEFAULT NULL,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY unique_event_user (`event_id`, `user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


COMMIT;
