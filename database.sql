-- FoodShare (BCI2323) - database structure
-- Import with phpMyAdmin: Import tab > choose this file > Go.
-- Safe to rerun: every table uses IF NOT EXISTS, so existing tables and data are kept.

CREATE DATABASE IF NOT EXISTS foodshare_db;
USE foodshare_db;

-- 1) users (Member 1: register, login, roles)
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','user') NOT NULL DEFAULT 'user',
    district VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    default_request_view ENUM('recipient','donor') NOT NULL DEFAULT 'recipient'
) ENGINE=InnoDB;

-- If users already existed without default_request_view (older local copies), run this once:
--   ALTER TABLE users ADD COLUMN default_request_view
--     ENUM('recipient','donor') NOT NULL DEFAULT 'recipient';

-- 2) food_listings (food listings module; donor_id -> users)
CREATE TABLE IF NOT EXISTS food_listings (
    listing_id INT AUTO_INCREMENT PRIMARY KEY,
    donor_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT DEFAULT NULL,
    category VARCHAR(100) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    expiry_date DATE NOT NULL,
    district VARCHAR(100) NOT NULL,
    address VARCHAR(255) NOT NULL,
    latitude DECIMAL(10,7) DEFAULT NULL,
    longitude DECIMAL(10,7) DEFAULT NULL,
    status ENUM('available','requested','collected') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_listings_donor (donor_id),
    KEY idx_listings_status_expiry (status, expiry_date),
    CONSTRAINT fk_listings_donor FOREIGN KEY (donor_id)
        REFERENCES users (user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 3) requests (pickup requests module; listing_id -> food_listings, recipient_id -> users)
CREATE TABLE IF NOT EXISTS requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    listing_id INT NOT NULL,
    recipient_id INT NOT NULL,
    quantity_requested INT UNSIGNED NOT NULL,
    note TEXT DEFAULT NULL,
    status ENUM('pending','approved','rejected','collected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_requests_listing_status (listing_id, status),
    KEY idx_requests_recipient_status (recipient_id, status),
    CONSTRAINT fk_requests_listing FOREIGN KEY (listing_id)
        REFERENCES food_listings (listing_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_requests_recipient FOREIGN KEY (recipient_id)
        REFERENCES users (user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4) pickup_centres (pickup centres module; independent table)
CREATE TABLE IF NOT EXISTS pickup_centres (
    centre_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    district VARCHAR(50) NOT NULL,
    address VARCHAR(255) NOT NULL,
    latitude DECIMAL(10,7) DEFAULT NULL,
    longitude DECIMAL(10,7) DEFAULT NULL,
    opening_hours VARCHAR(100) DEFAULT NULL,
    contact VARCHAR(30) DEFAULT NULL
) ENGINE=InnoDB;
