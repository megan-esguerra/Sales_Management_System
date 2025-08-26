<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('login.php');
}

// Get user information
$user_name = $_SESSION['user_name'];
$user_role = $_SESSION['user_role'];
$user_email = $_SESSION['user_email'];

// Get dashboard statistics
try {
    $pdo = getDatabaseConnection();
    
    // Get total customers
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM customers");
    $total_customers = $stmt->fetch()['total'];
    
    // Get total products
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE status = 'active'");
    $total_products = $stmt->fetch()['total'];
    
    // Get total sales this month
    $stmt = $pdo->query("SELECT COUNT(*) as total, COALESCE(SUM(total_amount), 0) as revenue FROM sales WHERE MONTH(sale_date) = MONTH(CURRENT_DATE()) AND YEAR(sale_date) = YEAR(CURRENT_DATE())");
    $sales_data = $stmt->fetch();
    $monthly_sales = $sales_data['total'];
    $monthly_revenue = $sales_data['revenue'];
    
    // Get recent sales
    $stmt = $pdo->query("SELECT s.*, c.name as customer_name FROM sales s JOIN customers c ON s.customer_id = c.id ORDER BY s.created_at DESC LIMIT 5");
    $recent_sales = $stmt->fetchAll();
    
} catch (Exception $e) {
    // Use default values if database is not available
    $total_customers = 25;
    $total_products = 150;
    $monthly_sales = 48;
    $monthly_revenue = 15750.00;
    $recent_sales = [];
}

$alert = getAlert();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sales Management System</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .dashboard-container {
            min-height: 100vh;
            height: 100vh;
            background: #f8fafc;
            display: flex;
            overflow: hidden;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background: #1a202c;
            color: white;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: all 0.3s ease;
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 0 20px 30px;
            border-bottom: 1px solid #2d3748;
        }
        
        .logo {
            font-size: 20px;
            font-weight: 700;
            color: #667eea;
        }
        
        .nav-menu {
            padding: 20px 0;
        }
        
        .nav-item {
            display: block;
            padding: 12px 20px;
            color: #cbd5e0;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .nav-item:hover, .nav-item.active {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
            border-left-color: #667eea;
        }
        
        .nav-item i {
            width: 20px;
            margin-right: 10px;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 280px;
            flex: 1;
            background: #f8fafc;
            width: calc(100vw - 280px);
            height: 100vh;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        
        .dashboard-header {
            background: white;
            padding: 20px 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .dashboard-title {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .dashboard-title h1 {
            color: #2d3748;
            font-size: 24px;
            font-weight: 600;
        }
        
        .breadcrumb {
            color: #718096;
            font-size: 14px;
        }
        
        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .search-box {
            position: relative;
        }
        
        .search-box input {
            padding: 8px 35px 8px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            width: 250px;
            font-size: 14px;
        }
        
        .search-box i {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
        }
        
        .notification-btn {
            position: relative;
            background: none;
            border: none;
            color: #718096;
            font-size: 18px;
            cursor: pointer;
            padding: 8px;
            border-radius: 50%;
            transition: all 0.3s ease;
        }
        
        .notification-btn:hover {
            background: #f7fafc;
            color: #667eea;
        }
        
        .notification-badge {
            position: absolute;
            top: 5px;
            right: 5px;
            background: #f56565;
            color: white;
            border-radius: 50%;
            width: 16px;
            height: 16px;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 12px;
            border-radius: 8px;
            background: #f7fafc;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .user-info:hover {
            background: #edf2f7;
        }
        
        .user-avatar {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
        }
        
        .user-details {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: 600;
            color: #2d3748;
            font-size: 14px;
        }
        
        .user-role {
            font-size: 12px;
            color: #718096;
        }
        
        .dashboard-content {
            padding: 25px 30px;
            flex: 1;
            overflow-y: auto;
            max-height: calc(100vh - 80px);
        }
        
        /* Welcome Section */
        .welcome-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 16px;
            padding: 30px;
            color: white;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        
        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse 4s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.5; }
            50% { transform: scale(1.1); opacity: 0.8; }
        }
        
        .welcome-content {
            position: relative;
            z-index: 2;
        }
        
        .welcome-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .welcome-subtitle {
            font-size: 16px;
            opacity: 0.9;
            margin-bottom: 20px;
        }
        
        .quick-actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .quick-action-btn {
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .quick-action-btn:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid #f1f5f9;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }
        
        .stat-card.customers::before { background: linear-gradient(90deg, #667eea, #764ba2); }
        .stat-card.products::before { background: linear-gradient(90deg, #48bb78, #38a169); }
        .stat-card.sales::before { background: linear-gradient(90deg, #ed8936, #dd6b20); }
        .stat-card.revenue::before { background: linear-gradient(90deg, #9f7aea, #805ad5); }
        
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }
        
        .stat-card.customers .stat-icon { background: linear-gradient(135deg, #667eea, #764ba2); }
        .stat-card.products .stat-icon { background: linear-gradient(135deg, #48bb78, #38a169); }
        .stat-card.sales .stat-icon { background: linear-gradient(135deg, #ed8936, #dd6b20); }
        .stat-card.revenue .stat-icon { background: linear-gradient(135deg, #9f7aea, #805ad5); }
        
        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 5px;
            line-height: 1;
        }
        
        .stat-label {
            color: #718096;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 15px;
        }
        
        .stat-trend {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .trend-up { color: #48bb78; }
        .trend-down { color: #f56565; }
        
        .content-grid {
            display: grid;
            grid-template-columns: 1.8fr 1.2fr;
            gap: 20px;
            margin-bottom: 25px;
            height: calc(100vh - 500px);
            min-height: 400px;
        }
        
        .recent-sales {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid #f1f5f9;
            height: 100%;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        
        .sales-table-container {
            flex: 1;
            overflow-y: auto;
            margin-top: 15px;
        }
        
        .section-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #2d3748;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .view-all-btn {
            color: #667eea;
            font-size: 14px;
            text-decoration: none;
            font-weight: 500;
        }
        
        .sales-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .sales-table th {
            background: #f8fafc;
            padding: 15px 12px;
            text-align: left;
            font-weight: 600;
            color: #4a5568;
            font-size: 14px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .sales-table td {
            padding: 15px 12px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 14px;
        }
        
        .sales-table tr:hover {
            background: #f8fafc;
        }
        
        .customer-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .customer-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            text-align: center;
            min-width: 80px;
        }
        
        .status-completed { background: #c6f6d5; color: #2f855a; }
        .status-pending { background: #fed7a1; color: #dd6b20; }
        .status-cancelled { background: #fed7d7; color: #c53030; }
        
        /* Activity Panel */
        .activity-panel {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid #f1f5f9;
            height: 100%;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        
        .activity-list {
            flex: 1;
            overflow-y: auto;
            margin-top: 15px;
        }
        
        .activity-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 15px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            color: white;
            background: linear-gradient(135deg, #667eea, #764ba2);
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-title {
            font-weight: 500;
            color: #2d3748;
            font-size: 14px;
            margin-bottom: 4px;
        }
        
        .activity-time {
            color: #718096;
            font-size: 12px;
        }
        
        /* Responsive Design */
        @media (max-width: 1400px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 1200px) {
            .content-grid {
                grid-template-columns: 1fr;
                height: auto;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }
            
            .main-content {
                margin-left: 0;
                width: 100vw;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .dashboard-header {
                padding: 15px 20px;
            }
            
            .dashboard-content {
                padding: 20px;
            }
            
            .search-box input {
                width: 200px;
            }
        }
        
        .logout-btn {
            background: #f56565;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s ease;
            margin-left: 10px;
        }
        
        .logout-btn:hover {
            background: #e53e3e;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar Navigation -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <i class="fas fa-chart-line"></i> SalesHub
                </div>
            </div>
            
            <nav class="nav-menu">
                <a href="#" class="nav-item active">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="#" class="nav-item">
                    <i class="fas fa-users"></i> Customers
                </a>
                <a href="#" class="nav-item">
                    <i class="fas fa-box"></i> Products
                </a>
                <a href="#" class="nav-item">
                    <i class="fas fa-shopping-cart"></i> Sales
                </a>
                <a href="#" class="nav-item">
                    <i class="fas fa-chart-bar"></i> Reports
                </a>
                <a href="#" class="nav-item">
                    <i class="fas fa-cog"></i> Settings
                </a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="dashboard-header">
                <div class="dashboard-title">
                    <h1>Dashboard</h1>
                    <div class="breadcrumb">
                        <i class="fas fa-home"></i> Home / Dashboard
                    </div>
                </div>
                
                <div class="header-actions">
                    <div class="search-box">
                        <input type="text" placeholder="Search anything...">
                        <i class="fas fa-search"></i>
                    </div>
                    
                    <button class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </button>
                    
                    <div class="user-info">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                        </div>
                        <div class="user-details">
                            <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
                            <div class="user-role"><?php echo ucfirst($user_role); ?></div>
                        </div>
                        <a href="logout.php" class="logout-btn">Logout</a>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-content">
                <?php if ($alert): ?>
                    <div class="alert alert-<?php echo $alert['type']; ?>" style="margin-bottom: 20px;">
                        <?php echo htmlspecialchars($alert['message']); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Welcome Section -->
                <div class="welcome-section">
                    <div class="welcome-content">
                        <h2 class="welcome-title">Welcome back, <?php echo htmlspecialchars($user_name); ?>!</h2>
                        <p class="welcome-subtitle">Here's what's happening with your sales today.</p>
                        <div class="quick-actions">
                            <a href="#" class="quick-action-btn">
                                <i class="fas fa-plus"></i> New Sale
                            </a>
                            <a href="#" class="quick-action-btn">
                                <i class="fas fa-user-plus"></i> Add Customer
                            </a>
                            <a href="#" class="quick-action-btn">
                                <i class="fas fa-chart-line"></i> View Reports
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card customers">
                        <div class="stat-header">
                            <div>
                                <div class="stat-number"><?php echo number_format($total_customers); ?></div>
                                <div class="stat-label">Total Customers</div>
                                <div class="stat-trend trend-up">
                                    <i class="fas fa-arrow-up"></i> +12% this month
                                </div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card products">
                        <div class="stat-header">
                            <div>
                                <div class="stat-number"><?php echo number_format($total_products); ?></div>
                                <div class="stat-label">Active Products</div>
                                <div class="stat-trend trend-up">
                                    <i class="fas fa-arrow-up"></i> +8% this month
                                </div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-box"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card sales">
                        <div class="stat-header">
                            <div>
                                <div class="stat-number"><?php echo number_format($monthly_sales); ?></div>
                                <div class="stat-label">Sales This Month</div>
                                <div class="stat-trend trend-up">
                                    <i class="fas fa-arrow-up"></i> +15% this month
                                </div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card revenue">
                        <div class="stat-header">
                            <div>
                                <div class="stat-number"><?php echo formatCurrency($monthly_revenue); ?></div>
                                <div class="stat-label">Monthly Revenue</div>
                                <div class="stat-trend trend-up">
                                    <i class="fas fa-arrow-up"></i> +23% this month
                                </div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Content Grid -->
                <div class="content-grid">
                    <!-- Recent Sales -->
                    <div class="recent-sales">
                        <div class="section-header">
                            <h2 class="section-title">
                                <i class="fas fa-chart-line"></i> Recent Sales
                            </h2>
                            <a href="#" class="view-all-btn">View All</a>
                        </div>
                        
                        <div class="sales-table-container">
                            <?php if (!empty($recent_sales)): ?>
                                <table class="sales-table">
                                    <thead>
                                        <tr>
                                            <th>Customer</th>
                                            <th>Amount</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_sales as $sale): ?>
                                            <tr>
                                                <td>
                                                    <div class="customer-cell">
                                                        <div class="customer-avatar">
                                                            <?php echo strtoupper(substr($sale['customer_name'], 0, 1)); ?>
                                                        </div>
                                                        <?php echo htmlspecialchars($sale['customer_name']); ?>
                                                    </div>
                                                </td>
                                                <td style="font-weight: 600;"><?php echo formatCurrency($sale['total_amount']); ?></td>
                                                <td><?php echo formatDate($sale['sale_date']); ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $sale['status']; ?>">
                                                        <?php echo ucfirst($sale['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <div style="text-align: center; padding: 40px; color: #718096;">
                                    <i class="fas fa-chart-line" style="font-size: 48px; margin-bottom: 15px; opacity: 0.3;"></i>
                                    <p style="font-size: 16px; margin-bottom: 10px;">No sales data available</p>
                                    <p style="font-size: 14px;">Start by adding some sales to see them here!</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Recent Activity -->
                    <div class="activity-panel">
                        <h2 class="section-title">
                            <i class="fas fa-clock"></i> Recent Activity
                        </h2>
                        
                        <div class="activity-list">
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">New customer registered</div>
                                    <div class="activity-time">2 minutes ago</div>
                                </div>
                            </div>
                            
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">Sale completed - $245.00</div>
                                    <div class="activity-time">15 minutes ago</div>
                                </div>
                            </div>
                            
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-box"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">Product inventory updated</div>
                                    <div class="activity-time">1 hour ago</div>
                                </div>
                            </div>
                            
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-chart-bar"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">Monthly report generated</div>
                                    <div class="activity-time">3 hours ago</div>
                                </div>
                            </div>
                            
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">Customer profile updated</div>
                                    <div class="activity-time">5 hours ago</div>
                                </div>
                            </div>
                            
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">Email campaign sent</div>
                                    <div class="activity-time">6 hours ago</div>
                                </div>
                            </div>
                            
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-cog"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">System backup completed</div>
                                    <div class="activity-time">8 hours ago</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Add some interactive functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Search functionality
            const searchInput = document.querySelector('.search-box input');
            searchInput.addEventListener('focus', function() {
                this.parentElement.style.borderColor = '#667eea';
            });
            
            searchInput.addEventListener('blur', function() {
                this.parentElement.style.borderColor = '#e2e8f0';
            });
            
            // Notification animation
            const notificationBtn = document.querySelector('.notification-btn');
            notificationBtn.addEventListener('click', function() {
                const badge = this.querySelector('.notification-badge');
                badge.style.animation = 'none';
                setTimeout(() => {
                    badge.style.animation = 'pulse 2s infinite';
                }, 10);
            });
            
            // Navigation highlighting
            const navItems = document.querySelectorAll('.nav-item');
            navItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    navItems.forEach(nav => nav.classList.remove('active'));
                    this.classList.add('active');
                });
            });
        });
    </script>
</body>
</html>
