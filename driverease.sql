-- ============================================================
-- DRIVEREASE Vehicle Rental Management System
-- Database Setup Script
-- Run this in phpMyAdmin or MySQL CLI
-- ============================================================

CREATE DATABASE IF NOT EXISTS driverease CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE driverease;

-- USER Table (all roles)
CREATE TABLE IF NOT EXISTS users (
    UserID INT AUTO_INCREMENT PRIMARY KEY,
    FullName VARCHAR(100) NOT NULL,
    Email VARCHAR(150) NOT NULL UNIQUE,
    PasswordHash VARCHAR(255) NOT NULL,
    Phone VARCHAR(20),
    Role ENUM('admin','owner','customer') NOT NULL DEFAULT 'customer',
    IsVerified TINYINT(1) DEFAULT 0,
    IsSuspended TINYINT(1) DEFAULT 0,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- CUSTOMER PROFILE
CREATE TABLE IF NOT EXISTS customer_profiles (
    CustomerID INT PRIMARY KEY,
    LicenseNumber VARCHAR(50),
    HomeAddress TEXT,
    VerificationStatus ENUM('pending','verified','rejected') DEFAULT 'pending',
    FOREIGN KEY (CustomerID) REFERENCES users(UserID) ON DELETE CASCADE
);

-- OWNER PROFILE
CREATE TABLE IF NOT EXISTS owner_profiles (
    OwnerID INT PRIMARY KEY,
    BusinessName VARCHAR(150),
    RegistrationNumber VARCHAR(50),
    AverageRating DECIMAL(3,2) DEFAULT 0.00,
    FOREIGN KEY (OwnerID) REFERENCES users(UserID) ON DELETE CASCADE
);

-- VEHICLE Table
CREATE TABLE IF NOT EXISTS vehicles (
    VehicleID INT AUTO_INCREMENT PRIMARY KEY,
    OwnerID INT NOT NULL,
    Make VARCHAR(50) NOT NULL,
    Model VARCHAR(50) NOT NULL,
    Year INT NOT NULL,
    Category ENUM('sedan','suv','van','bike','truck','luxury') NOT NULL,
    Transmission ENUM('manual','automatic') NOT NULL,
    FuelType ENUM('petrol','diesel','electric','hybrid') DEFAULT 'petrol',
    Seats INT DEFAULT 4,
    DailyRate DECIMAL(10,2) NOT NULL,
    SecurityDeposit DECIMAL(10,2) NOT NULL,
    Description TEXT,
    Status ENUM('available','rented','maintenance','inactive') DEFAULT 'available',
    IsFlashSale TINYINT(1) DEFAULT 0,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (OwnerID) REFERENCES users(UserID) ON DELETE CASCADE
);

-- VEHICLE IMAGES
CREATE TABLE IF NOT EXISTS vehicle_images (
    ImageID INT AUTO_INCREMENT PRIMARY KEY,
    VehicleID INT NOT NULL,
    ImageURL VARCHAR(255) NOT NULL,
    IsPrimary TINYINT(1) DEFAULT 0,
    FOREIGN KEY (VehicleID) REFERENCES vehicles(VehicleID) ON DELETE CASCADE
);

-- BOOKINGS Table
CREATE TABLE IF NOT EXISTS bookings (
    BookingID INT AUTO_INCREMENT PRIMARY KEY,
    CustomerID INT NOT NULL,
    VehicleID INT NOT NULL,
    StartDate DATE NOT NULL,
    EndDate DATE NOT NULL,
    TotalAmount DECIMAL(10,2) NOT NULL,
    DepositAmount DECIMAL(10,2) NOT NULL,
    Status ENUM('pending','approved','declined','active','completed','cancelled') DEFAULT 'pending',
    OwnerNote TEXT,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (CustomerID) REFERENCES users(UserID),
    FOREIGN KEY (VehicleID) REFERENCES vehicles(VehicleID)
);

-- PAYMENT Table
CREATE TABLE IF NOT EXISTS payments (
    PaymentID INT AUTO_INCREMENT PRIMARY KEY,
    BookingID INT NOT NULL UNIQUE,
    Amount DECIMAL(10,2) NOT NULL,
    PaymentDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PaymentMethod ENUM('cash','card','online') DEFAULT 'online',
    TransactionRef VARCHAR(100),
    Status ENUM('pending','completed','refunded','failed') DEFAULT 'pending',
    FOREIGN KEY (BookingID) REFERENCES bookings(BookingID)
);

-- REVIEWS Table
CREATE TABLE IF NOT EXISTS reviews (
    ReviewID INT AUTO_INCREMENT PRIMARY KEY,
    BookingID INT NOT NULL UNIQUE,
    CustomerID INT NOT NULL,
    VehicleID INT NOT NULL,
    Rating INT CHECK (Rating BETWEEN 1 AND 5),
    Comment TEXT,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (BookingID) REFERENCES bookings(BookingID),
    FOREIGN KEY (CustomerID) REFERENCES users(UserID),
    FOREIGN KEY (VehicleID) REFERENCES vehicles(VehicleID)
);

-- FLASH SALE Table
CREATE TABLE IF NOT EXISTS flash_sales (
    SaleID INT AUTO_INCREMENT PRIMARY KEY,
    VehicleID INT NOT NULL,
    DiscountPercentage DECIMAL(5,2) NOT NULL,
    StartTime DATETIME NOT NULL,
    EndTime DATETIME NOT NULL,
    IsActive TINYINT(1) DEFAULT 1,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (VehicleID) REFERENCES vehicles(VehicleID) ON DELETE CASCADE
);

-- ALERTS Table (idle vehicle notifications)
CREATE TABLE IF NOT EXISTS alerts (
    AlertID INT AUTO_INCREMENT PRIMARY KEY,
    VehicleID INT NOT NULL,
    OwnerID INT NOT NULL,
    AlertType ENUM('idle_vehicle','booking_request','booking_approved','booking_declined','review','system') DEFAULT 'idle_vehicle',
    Message TEXT NOT NULL,
    IsRead TINYINT(1) DEFAULT 0,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (VehicleID) REFERENCES vehicles(VehicleID) ON DELETE CASCADE,
    FOREIGN KEY (OwnerID) REFERENCES users(UserID) ON DELETE CASCADE
);

-- NOTIFICATIONS for customers/admins
CREATE TABLE IF NOT EXISTS notifications (
    NotifID INT AUTO_INCREMENT PRIMARY KEY,
    UserID INT NOT NULL,
    Title VARCHAR(150),
    Message TEXT NOT NULL,
    IsRead TINYINT(1) DEFAULT 0,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (UserID) REFERENCES users(UserID) ON DELETE CASCADE
);

-- ============================================================
-- SEED DATA
-- ============================================================

-- Admin account (password: Admin@123)
INSERT INTO users (FullName, Email, PasswordHash, Phone, Role, IsVerified) VALUES
('System Administrator', 'admin@driverease.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0771234567', 'admin', 1);

-- Owner accounts (password: Owner@123)
INSERT INTO users (FullName, Email, PasswordHash, Phone, Role, IsVerified) VALUES
('Kamal Perera', 'kamal@driverease.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0777654321', 'owner', 1),
('Sunith Fernando', 'sunith@driverease.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0769887766', 'owner', 1);

-- Customer account (password: Customer@123)
INSERT INTO users (FullName, Email, PasswordHash, Phone, Role, IsVerified) VALUES
('Nimal Silva', 'nimal@driverease.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0712233445', 'customer', 1);

-- Owner profiles
INSERT INTO owner_profiles (OwnerID, BusinessName, RegistrationNumber, AverageRating) VALUES
(2, 'Kamal Rentals Pvt Ltd', 'PVT-2021-4456', 4.70),
(3, 'Sunith Auto Services', 'PVT-2020-8812', 4.50);

-- Customer profile
INSERT INTO customer_profiles (CustomerID, LicenseNumber, HomeAddress, VerificationStatus) VALUES
(4, 'B-1234567', '45, Galle Road, Colombo 03', 'verified');

-- Vehicles
INSERT INTO vehicles (OwnerID, Make, Model, Year, Category, Transmission, FuelType, Seats, DailyRate, SecurityDeposit, Description, Status) VALUES
(2, 'Toyota', 'Aqua', 2022, 'sedan', 'automatic', 'hybrid', 5, 5500.00, 15000.00, 'Fuel-efficient hybrid sedan. Perfect for city drives. AC, Bluetooth, USB charging.', 'available'),
(2, 'Toyota', 'Hilux', 2021, 'truck', 'manual', 'diesel', 5, 8500.00, 25000.00, 'Heavy duty pickup truck. Suitable for rural roads and rough terrain.', 'available'),
(2, 'Honda', 'Vezel', 2023, 'suv', 'automatic', 'petrol', 5, 7000.00, 20000.00, 'Modern compact SUV with spacious interior. Great fuel economy.', 'available'),
(3, 'BMW', '3 Series', 2022, 'luxury', 'automatic', 'petrol', 5, 18000.00, 50000.00, 'Luxury executive sedan. Premium sound system, leather seats, sun roof.', 'available'),
(3, 'Suzuki', 'Alto', 2021, 'sedan', 'manual', 'petrol', 4, 3500.00, 10000.00, 'Budget friendly city car. Ideal for short trips. Great fuel economy.', 'available'),
(3, 'Mitsubishi', 'Outlander', 2020, 'suv', 'automatic', 'diesel', 7, 9500.00, 30000.00, '7-seater SUV. Spacious for family trips. 4WD available.', 'available');

-- Vehicle images (placeholder paths)
INSERT INTO vehicle_images (VehicleID, ImageURL, IsPrimary) VALUES
(1, 'uploads/vehicles/aqua.jpg', 1),
(2, 'uploads/vehicles/hilux.jpg', 1),
(3, 'uploads/vehicles/vezel.jpg', 1),
(4, 'uploads/vehicles/bmw.jpg', 1),
(5, 'uploads/vehicles/alto.jpg', 1),
(6, 'uploads/vehicles/outlander.jpg', 1);

-- Sample flash sale
INSERT INTO flash_sales (VehicleID, DiscountPercentage, StartTime, EndTime, IsActive) VALUES
(5, 20.00, NOW(), DATE_ADD(NOW(), INTERVAL 3 DAY), 1);

-- Update vehicle 5 flash sale flag
UPDATE vehicles SET IsFlashSale = 1 WHERE VehicleID = 5;

-- Sample booking
INSERT INTO bookings (CustomerID, VehicleID, StartDate, EndDate, TotalAmount, DepositAmount, Status) VALUES
(4, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 3 DAY), 16500.00, 15000.00, 'approved');

INSERT INTO payments (BookingID, Amount, PaymentMethod, TransactionRef, Status) VALUES
(1, 16500.00, 'online', 'TXN-2025-001', 'completed');

-- Sample review
INSERT INTO reviews (BookingID, CustomerID, VehicleID, Rating, Comment) VALUES
(1, 4, 1, 5, 'Excellent car! Very clean and well maintained. Kamal is very professional.');

-- Idle vehicle alert
INSERT INTO alerts (VehicleID, OwnerID, AlertType, Message, IsRead) VALUES
(2, 2, 'idle_vehicle', 'Your Toyota Hilux has been idle for 14+ days. Consider activating a Flash Sale to attract customers.', 0);
