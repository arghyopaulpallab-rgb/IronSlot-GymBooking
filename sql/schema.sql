CREATE DATABASE IF NOT EXISTS gym_booking_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE gym_booking_db;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('member', 'trainer', 'admin') NOT NULL DEFAULT 'member',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE trainers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    specialization VARCHAR(120) NOT NULL,
    bio TEXT,
    hourly_capacity INT NOT NULL DEFAULT 5,
    CONSTRAINT fk_trainers_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

CREATE TABLE time_slots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slot_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    max_capacity INT NOT NULL DEFAULT 15,
    trainer_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_slots_trainer FOREIGN KEY (trainer_id) REFERENCES trainers (id) ON DELETE SET NULL
);

CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    slot_id INT NOT NULL,
    status ENUM(
        'booked',
        'cancelled',
        'completed'
    ) NOT NULL DEFAULT 'booked',
    booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_bookings_slot FOREIGN KEY (slot_id) REFERENCES time_slots (id) ON DELETE CASCADE
);

CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reviews_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

INSERT INTO
    users (
        name,
        email,
        password_hash,
        role
    )
VALUES (
        'Gym Admin',
        'admin@gym.local',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        'admin'
    ),
    (
        'Coach Rafiq',
        'trainer@gym.local',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        'trainer'
    ),
    (
        'Member Tareq',
        'member@gym.local',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        'member'
    );

INSERT INTO
    trainers (
        user_id,
        specialization,
        bio,
        hourly_capacity
    )
VALUES (
        2,
        'Strength & Classic Physique',
        '5+ years coaching lifters and beginners.',
        5
    );

INSERT INTO
    time_slots (
        slot_date,
        start_time,
        end_time,
        max_capacity,
        trainer_id
    )
VALUES (
        CURDATE(),
        '07:00:00',
        '08:00:00',
        15,
        1
    ),
    (
        CURDATE(),
        '09:00:00',
        '10:00:00',
        15,
        1
    ),
    (
        CURDATE(),
        '17:00:00',
        '18:00:00',
        2,
        1
    ),
    (
        DATE_ADD(CURDATE(), INTERVAL 1 DAY),
        '08:00:00',
        '09:00:00',
        15,
        1
    ),
    (
        DATE_ADD(CURDATE(), INTERVAL 1 DAY),
        '18:00:00',
        '19:00:00',
        12,
        1
    );