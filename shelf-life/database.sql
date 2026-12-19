-- Create the database if it doesn't exist
CREATE DATABASE IF NOT EXISTS shelf_life_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shelf_life_db;

-- 1. Users Table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Media Items Table (Linked to Users via user_id)
CREATE TABLE media_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    category ENUM('Book', 'Movie', 'Video Game', 'Board Game') NOT NULL,
    format ENUM('Physical', 'Digital') NOT NULL,
    status ENUM('Unplayed', 'In Progress', 'Completed') DEFAULT 'Unplayed',
    rating TINYINT UNSIGNED DEFAULT NULL, -- 1 to 5 stars (NULL if unrated)
    is_wishlist BOOLEAN DEFAULT FALSE,    -- Stretch Goal: Wishlist toggle
    borrower_name VARCHAR(100) DEFAULT NULL, -- Stretch Goal: Lending tracker
    date_lent DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

ALTER TABLE media_items
ADD COLUMN image_path VARCHAR(255) DEFAULT NULL AFTER rating;