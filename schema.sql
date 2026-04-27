-- E-Commerce Database Schema

CREATE DATABASE IF NOT EXISTS ecommerce_db;
USE ecommerce_db;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(15) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_phone (phone)
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    category_id INT,
    brand VARCHAR(100),
    image VARCHAR(255),
    stock_quantity INT DEFAULT 0,
    rating DECIMAL(2, 1) DEFAULT 0.0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_category (category_id),
    INDEX idx_price (price),
    INDEX idx_rating (rating)
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    delivery_address TEXT NOT NULL,
    delivery_phone VARCHAR(15) NOT NULL,
    delivery_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_order_number (order_number),
    INDEX idx_status (status)
);

-- Order Items table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_order (order_id)
);

-- Payments table
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    payment_method ENUM('cash_on_delivery', 'card') NOT NULL,
    payment_status ENUM('pending', 'success', 'failed') DEFAULT 'pending',
    transaction_id VARCHAR(100),
    amount DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    INDEX idx_order (order_id)
);

-- Support Requests table
CREATE TABLE IF NOT EXISTS support_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference_number VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    image VARCHAR(255),
    status ENUM('open', 'in_progress', 'closed') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_reference (reference_number)
);

-- Support Responses table
CREATE TABLE IF NOT EXISTS support_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    message TEXT NOT NULL,
    is_staff BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES support_requests(id) ON DELETE CASCADE,
    INDEX idx_request (request_id)
);

-- Saved Products table
CREATE TABLE IF NOT EXISTS saved_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_saved (user_id, product_id),
    INDEX idx_user (user_id)
);

-- Insert sample categories
INSERT INTO categories (name, description) VALUES
('Electronics', 'Electronic devices and gadgets'),
('Clothing', 'Fashion and apparel'),
('Books', 'Books and magazines'),
('Home & Garden', 'Home decor and garden supplies'),
('Sports', 'Sports equipment and accessories');

-- Insert Car Accessories Products
INSERT INTO products (name, description, price, category_id, brand, image, stock_quantity, rating) VALUES

('Car Phone Holder', 'Adjustable dashboard phone holder', 14.99, 1, 'AutoGrip', 'phone_holder.jpg', 120, 4.4),

('LED Interior Lights', 'Colorful LED ambient interior lighting', 22.50, 1, 'GlowDrive', 'led_lights.jpg', 80, 4.6),

('Car Seat Covers', 'Premium leather seat covers set', 89.99, 1, 'ComfortRide', 'seat_covers.jpg', 60, 4.5),

('Steering Wheel Cover', 'Anti-slip steering wheel cover', 19.99, 1, 'DriveSafe', 'steering_cover.jpg', 150, 4.3),

('Car Air Freshener', 'Long-lasting car perfume', 6.99, 1, 'FreshRide', 'air_freshener.jpg', 300, 4.1),

('Parking Sensors', 'Rear parking sensor system', 49.99, 1, 'ParkAssist', 'parking_sensor.jpg', 40, 4.4),

('Dash Camera', 'Full HD dash cam recorder', 79.99, 1, 'RoadWatch', 'dashcam.jpg', 70, 4.6),

('USB Car Charger', 'Dual port fast car charger', 12.99, 1, 'ChargeMax', 'usb_charger.jpg', 200, 4.2),

('Car Vacuum Cleaner', 'Portable car vacuum cleaner', 39.99, 1, 'CleanDrive', 'vacuum.jpg', 90, 4.5),

('Sunshade', 'Front windshield sunshade', 15.99, 1, 'SunBlock', 'sunshade.jpg', 110, 4.0),

('Blind Spot Mirrors', 'Wide angle blind spot mirrors', 8.99, 1, 'SafeView', 'blind_spot.jpg', 250, 4.3),

('Car Organizer', 'Back seat storage organizer', 27.99, 1, 'OrganizeIt', 'organizer.jpg', 75, 4.4),

('Tire Pressure Gauge', 'Digital tire pressure meter', 18.99, 1, 'TireCheck', 'pressure_gauge.jpg', 95, 4.5),

('Car Floor Mats', 'All-weather floor mats', 45.99, 1, 'FloorGuard', 'floor_mats.jpg', 65, 4.6),

('Bluetooth FM Transmitter', 'Wireless FM transmitter with USB', 25.99, 1, 'SoundDrive', 'fm_transmitter.jpg', 130, 4.2);

