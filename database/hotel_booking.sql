-- Hotel Booking Database Schema
-- This file contains the complete SQL schema for the Hotel Booking System

-- Create database
CREATE DATABASE IF NOT EXISTS hotel_booking;
USE hotel_booking;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    profile_image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Hotels table
CREATE TABLE IF NOT EXISTS hotels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    location VARCHAR(255) NOT NULL,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    price_per_night DECIMAL(10, 2) NOT NULL,
    amenities TEXT,
    images TEXT,
    rating DECIMAL(3, 2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    hotel_id INT NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    guests INT NOT NULL,
    total_price DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled', 'completed') DEFAULT 'pending',
    special_requests TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
);

-- Reviews table
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    hotel_id INT NOT NULL,
    booking_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

-- Payments table
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    transaction_id VARCHAR(100),
    status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

-- Notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('booking', 'payment', 'promotion', 'system') DEFAULT 'system',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert sample users
INSERT INTO users (first_name, last_name, email, password, phone, address) VALUES
('John', 'Doe', 'john.doe@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1234567890', '123 Main St, New York, NY'),
('Jane', 'Smith', 'jane.smith@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1987654321', '456 Oak Ave, Los Angeles, CA');

-- Insert sample hotels
INSERT INTO hotels (name, description, location, latitude, longitude, price_per_night, amenities, images, rating) VALUES
('Grand Plaza Hotel', 'Luxurious 5-star hotel in the heart of the city with stunning views and premium amenities.', 'New York, USA', 40.7128, -74.0060, 120.00, '["Free WiFi", "Swimming Pool", "Spa", "Restaurant", "Fitness Center"]', '["hotel1.jpg", "hotel1_2.jpg", "hotel1_3.jpg"]', 4.8),
('Sunset Resort', 'Beautiful beachfront resort with private beach access and tropical gardens.', 'Bali, Indonesia', -8.4095, 115.1889, 95.00, '["Free WiFi", "Restaurant", "Spa", "Beach Access", "Pool"]', '["hotel2.jpg", "hotel2_2.jpg", "hotel2_3.jpg"]', 4.7),
('Mountain View Lodge', 'Cozy lodge nestled in the Swiss Alps with breathtaking mountain views and ski access.', 'Swiss Alps, Switzerland', 46.8182, 8.2275, 150.00, '["Free WiFi", "Fireplace", "Ski Access", "Restaurant", "Bar"]', '["hotel3.jpg", "hotel3_2.jpg", "hotel3_3.jpg"]', 4.9);

-- Insert sample bookings
INSERT INTO bookings (user_id, hotel_id, check_in, check_out, guests, total_price, status, special_requests) VALUES
(1, 1, '2023-12-15', '2023-12-20', 2, 600.00, 'confirmed', 'Please provide a room with city view'),
(2, 2, '2023-12-18', '2023-12-25', 4, 665.00, 'pending', 'We are celebrating our anniversary');

-- Insert sample reviews
INSERT INTO reviews (user_id, hotel_id, booking_id, rating, comment) VALUES
(1, 1, 1, 5, 'Amazing hotel with excellent service and great location. Will definitely come back!'),
(2, 2, 2, 4, 'Beautiful resort with friendly staff. The beach was pristine and the food was delicious.');

-- Insert sample payments
INSERT INTO payments (booking_id, amount, payment_method, transaction_id, status) VALUES
(1, 600.00, 'credit_card', 'txn_123456789', 'completed'),
(2, 665.00, 'paypal', 'txn_987654321', 'pending');

-- Insert sample notifications
INSERT INTO notifications (user_id, title, message, type, is_read) VALUES
(1, 'Booking Confirmed', 'Your booking at Grand Plaza Hotel has been confirmed.', 'booking', 1),
(1, 'Special Offer', 'Get 20% off on your next booking with promo code WINTER20.', 'promotion', 0),
(2, 'Payment Pending', 'Please complete your payment for booking at Sunset Resort.', 'payment', 0);