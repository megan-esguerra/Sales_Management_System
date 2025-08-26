<?php
// Database setup script for Sales Management System
require_once 'config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Setup - Sales Management System</title>
    <style>
        body { 
            font-family: 'Inter', Arial, sans-serif; 
            margin: 50px auto; 
            max-width: 800px; 
            line-height: 1.6;
            background: #f8fafc;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        h1 { color: #333; text-align: center; }
        .success { color: #48bb78; background: #f0fff4; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { color: #e53e3e; background: #fef5f5; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .info { color: #3182ce; background: #f0f9ff; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .credentials { background: #f7fafc; padding: 20px; border-radius: 5px; margin: 20px 0; }
        .btn {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
            font-weight: 500;
        }
        .btn:hover { background: #5a67d8; }
        ul { list-style: none; padding: 0; }
        li { background: #edf2f7; margin: 5px 0; padding: 8px 12px; border-radius: 4px; }
    </style>
</head>
<body>
<div class='container'>";

echo "<h1>🛠️ Sales Management System Database Setup</h1>";

try {
    // First, try to connect to MySQL server without specifying database
    $pdo_server = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
    $pdo_server->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<div class='success'>✅ Connected to MySQL server successfully!</div>";
    
    // Create database if it doesn't exist
    $pdo_server->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME);
    echo "<div class='success'>✅ Database '" . DB_NAME . "' created/verified!</div>";
    
    // Now connect to the specific database
    $pdo = getDatabaseConnection();
    echo "<div class='success'>✅ Connected to '" . DB_NAME . "' database!</div>";
    
    // Create tables
    $tables = [
        "users" => "
            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                first_name VARCHAR(50) NOT NULL,
                last_name VARCHAR(50) NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                role ENUM('admin', 'manager', 'sales', 'customer') DEFAULT 'sales',
                active TINYINT(1) DEFAULT 1,
                remember_token VARCHAR(255) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )",
        
        "customers" => "
            CREATE TABLE IF NOT EXISTS customers (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                phone VARCHAR(20),
                address TEXT,
                city VARCHAR(50),
                state VARCHAR(50),
                zip_code VARCHAR(10),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )",
        
        "products" => "
            CREATE TABLE IF NOT EXISTS products (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                description TEXT,
                price DECIMAL(10,2) NOT NULL,
                stock_quantity INT DEFAULT 0,
                category VARCHAR(50),
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )",
        
        "sales" => "
            CREATE TABLE IF NOT EXISTS sales (
                id INT AUTO_INCREMENT PRIMARY KEY,
                customer_id INT,
                user_id INT,
                product_id INT,
                quantity INT NOT NULL,
                unit_price DECIMAL(10,2) NOT NULL,
                total_amount DECIMAL(10,2) NOT NULL,
                sale_date DATE NOT NULL,
                status ENUM('pending', 'completed', 'cancelled') DEFAULT 'completed',
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
            )",
        
        "login_logs" => "
            CREATE TABLE IF NOT EXISTS login_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT,
                ip_address VARCHAR(45),
                user_agent TEXT,
                login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )",
        
        "activity_logs" => "
            CREATE TABLE IF NOT EXISTS activity_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT,
                action VARCHAR(100) NOT NULL,
                details TEXT,
                ip_address VARCHAR(45),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            )"
    ];
    
    foreach ($tables as $table_name => $sql) {
        $pdo->exec($sql);
        echo "<div class='success'>✅ Table '$table_name' created/verified!</div>";
    }
    
    // Check if users exist, if not insert demo users
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $user_count = $stmt->fetch()['count'];
    
    if ($user_count == 0) {
        echo "<div class='info'>📝 Inserting demo users...</div>";
        
        // Hash the demo password
        $hashed_password = password_hash('demo123', PASSWORD_DEFAULT);
        
        $users = [
            ['Demo', 'User', 'demo@sales.com', $hashed_password, 'admin'],
            ['John', 'Admin', 'admin@sales.com', $hashed_password, 'admin'],
            ['Jane', 'Manager', 'manager@sales.com', $hashed_password, 'manager'],
            ['Mike', 'Sales', 'sales@sales.com', $hashed_password, 'sales'],
            ['Sarah', 'Johnson', 'sarah@example.com', $hashed_password, 'sales']
        ];
        
        $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password, role) VALUES (?, ?, ?, ?, ?)");
        foreach ($users as $user) {
            $stmt->execute($user);
        }
        echo "<div class='success'>✅ Demo users inserted!</div>";
    } else {
        echo "<div class='info'>ℹ️ Users already exist ($user_count users found)</div>";
    }
    
    // Insert demo customers if none exist
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM customers");
    $customer_count = $stmt->fetch()['count'];
    
    if ($customer_count == 0) {
        echo "<div class='info'>📝 Inserting demo customers...</div>";
        
        $customers = [
            ['Alice Cooper', 'alice@example.com', '555-0101', '123 Main St', 'New York', 'NY', '10001'],
            ['Bob Smith', 'bob@example.com', '555-0102', '456 Oak Ave', 'Los Angeles', 'CA', '90210'],
            ['Carol Johnson', 'carol@example.com', '555-0103', '789 Pine Rd', 'Chicago', 'IL', '60601'],
            ['David Brown', 'david@example.com', '555-0104', '321 Elm St', 'Houston', 'TX', '77001'],
            ['Emma Davis', 'emma@example.com', '555-0105', '654 Maple Dr', 'Phoenix', 'AZ', '85001']
        ];
        
        $stmt = $pdo->prepare("INSERT INTO customers (name, email, phone, address, city, state, zip_code) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($customers as $customer) {
            $stmt->execute($customer);
        }
        echo "<div class='success'>✅ Demo customers inserted!</div>";
    }
    
    // Insert demo products if none exist
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
    $product_count = $stmt->fetch()['count'];
    
    if ($product_count == 0) {
        echo "<div class='info'>📝 Inserting demo products...</div>";
        
        $products = [
            ['Laptop Pro', 'High-performance laptop for professionals', 1299.99, 50, 'Electronics'],
            ['Wireless Mouse', 'Ergonomic wireless mouse with long battery life', 29.99, 200, 'Electronics'],
            ['Office Chair', 'Comfortable ergonomic office chair', 199.99, 75, 'Furniture'],
            ['Desk Lamp', 'LED desk lamp with adjustable brightness', 49.99, 150, 'Lighting'],
            ['Notebook Set', 'Set of 3 premium notebooks', 19.99, 300, 'Office Supplies'],
            ['Smartphone', 'Latest smartphone with advanced features', 799.99, 100, 'Electronics'],
            ['Tablet', '10-inch tablet perfect for work and entertainment', 399.99, 80, 'Electronics'],
            ['Headphones', 'Noise-cancelling wireless headphones', 149.99, 120, 'Electronics']
        ];
        
        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, stock_quantity, category) VALUES (?, ?, ?, ?, ?)");
        foreach ($products as $product) {
            $stmt->execute($product);
        }
        echo "<div class='success'>✅ Demo products inserted!</div>";
    }
    
    // Insert demo sales if none exist
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM sales");
    $sales_count = $stmt->fetch()['count'];
    
    if ($sales_count == 0) {
        echo "<div class='info'>📝 Inserting demo sales...</div>";
        
        $sales = [
            [1, 1, 1, 2, 1299.99, 2599.98, '2024-08-15', 'completed'],
            [2, 2, 3, 1, 199.99, 199.99, '2024-08-16', 'completed'],
            [3, 3, 2, 5, 29.99, 149.95, '2024-08-17', 'completed'],
            [4, 1, 6, 1, 799.99, 799.99, '2024-08-18', 'completed'],
            [5, 2, 4, 3, 49.99, 149.97, '2024-08-19', 'completed'],
            [1, 3, 5, 10, 19.99, 199.90, '2024-08-20', 'completed'],
            [2, 1, 7, 2, 399.99, 799.98, '2024-08-21', 'completed'],
            [3, 2, 8, 1, 149.99, 149.99, '2024-08-22', 'completed']
        ];
        
        $stmt = $pdo->prepare("INSERT INTO sales (customer_id, user_id, product_id, quantity, unit_price, total_amount, sale_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($sales as $sale) {
            $stmt->execute($sale);
        }
        echo "<div class='success'>✅ Demo sales data inserted!</div>";
    }
    
    echo "<div class='success'>🎉 Database setup completed successfully!</div>";
    
    echo "<div class='credentials'>
        <h3>🔑 Demo Login Credentials:</h3>
        <ul>
            <li><strong>Demo User (Admin):</strong> demo@sales.com / demo123</li>
            <li><strong>Admin:</strong> admin@sales.com / demo123</li>
            <li><strong>Manager:</strong> manager@sales.com / demo123</li>
            <li><strong>Sales Rep:</strong> sales@sales.com / demo123</li>
        </ul>
    </div>";
    
    echo "<p style='text-align: center;'>";
    echo "<a href='login.php' class='btn'>🚀 Go to Login Page</a>";
    echo "</p>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Setup Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<div class='info'>
        <h4>Troubleshooting Steps:</h4>
        <ol>
            <li>Make sure XAMPP is running and MySQL service is started</li>
            <li>Check that your database credentials in config.php are correct</li>
            <li>Ensure MySQL is running on the default port (3306)</li>
            <li>Try accessing phpMyAdmin to verify MySQL is working</li>
        </ol>
    </div>";
}

echo "</div></body></html>";
?>
