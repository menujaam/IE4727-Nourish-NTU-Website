-- Create the database
CREATE DATABASE IF NOT EXISTS nourishntu;
USE nourishntu;

-- Create orders table
CREATE TABLE IF NOT EXISTS orders (
    order_id INT PRIMARY KEY AUTO_INCREMENT,
    customer_name VARCHAR(100) NOT NULL,
    customer_email VARCHAR(100) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    order_type ENUM('Pickup', 'Delivery') NOT NULL,
    delivery_address VARCHAR(200),
    total_price DECIMAL(10, 2) NOT NULL,
    order_date DATETIME NOT NULL,
    order_status ENUM('Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create order_items table
CREATE TABLE IF NOT EXISTS order_items (
    item_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    stall VARCHAR(50) NOT NULL,
    item_name VARCHAR(100) NOT NULL,
    size ENUM('Regular', 'Upsized') NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE ON UPDATE CASCADE
);

-- Create feedback table (for the feedback form)
CREATE TABLE IF NOT EXISTS feedback (
    feedback_id INT PRIMARY KEY AUTO_INCREMENT,
    customer_name VARCHAR(100) NOT NULL,
    customer_email VARCHAR(100) NOT NULL,
    stall VARCHAR(50),
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comments TEXT NOT NULL,
    feedback_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create indexes for better performance
CREATE INDEX idx_order_date ON orders(order_date);
CREATE INDEX idx_customer_email ON orders(customer_email);
CREATE INDEX idx_order_status ON orders(order_status);
CREATE INDEX idx_order_id ON order_items(order_id);
CREATE INDEX idx_feedback_date ON feedback(feedback_date);
CREATE INDEX idx_feedback_rating ON feedback(rating);

-- Create view for order summary with items
CREATE OR REPLACE VIEW order_summary AS
SELECT 
    o.order_id,
    o.customer_name,
    o.customer_email,
    o.customer_phone,
    o.order_type,
    o.delivery_address,
    o.total_price,
    o.order_date,
    o.order_status,
    oi.stall,
    oi.item_name,
    oi.size,
    oi.price,
    oi.quantity,
    oi.subtotal
FROM orders o
LEFT JOIN order_items oi ON o.order_id = oi.order_id
ORDER BY o.order_date DESC;

-- Create view for feedback summary
CREATE OR REPLACE VIEW feedback_summary AS
SELECT 
    feedback_id,
    customer_name,
    customer_email,
    stall,
    rating,
    LEFT(comments, 100) as comment_preview,
    feedback_date
FROM feedback
ORDER BY feedback_date DESC;

-- list of stalls, menu items, and size options (with the associated price) for menu items

CREATE TABLE IF NOT EXISTS stalls (
  stall_id INT AUTO_INCREMENT PRIMARY KEY,

  stall_name VARCHAR(50) NOT NULL,
  stall_description VARCHAR(200) NOT NULL,
  stall_mobile_number VARCHAR(15) NOT NULL,
  stall_email VARCHAR(80) NOT NULL,
  stall_opening_hours VARCHAR(100) NOT NULL
);

-- for menus: each stall should actually have its own table to store its menu? or just add stall id as a foreign key to menu items here?
CREATE TABLE IF NOT EXISTS menu_items (
  item_id INT AUTO_INCREMENT PRIMARY KEY,
  stall_id INT,

  item_name VARCHAR(50) NOT NULL,
  item_description VARCHAR(200) NOT NULL,

  FOREIGN KEY (stall_id) REFERENCES stalls(stall_id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS item_sizes_prices (
  item_size_price_id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT,

  item_size_name VARCHAR(50) NOT NULL,
  item_size_price DECIMAL(6,2), -- could change to 4,2 if needed

  FOREIGN KEY (item_id) REFERENCES menu_items(item_id) ON DELETE CASCADE ON UPDATE CASCADE
); 


--  stall (login and general) information

CREATE TABLE IF NOT EXISTS stall_users (
  stall_user_id INT AUTO_INCREMENT PRIMARY KEY,
  stall_id INT,

  stall_user_username VARCHAR(50) NOT NULL,
  stall_user_email VARCHAR(80) NOT NULL,
  stall_user_mobile VARCHAR(50) NOT NULL,
  stall_user_password VARCHAR(80) NOT NULL, -- store hashed password, hashed using bcrypt? (check how many varchar needed)
  
  FOREIGN KEY (stall_id) REFERENCES stalls(stall_id) ON DELETE CASCADE ON UPDATE CASCADE
);
