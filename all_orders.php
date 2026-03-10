<?php
// المسار: C:\xampp\htdocs\delivery\admin\all_orders.php

session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once '../config/db_connection.php';
require_once '../includes/functions.php';

// التصفية
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$driver_filter = isset($_GET['driver']) ? $_GET['driver'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// بناء الاستعلام
$sql = "
    SELECT o.*, u.full_name as driver_name 
    FROM orders o 
    JOIN users u ON o.driver_id = u.id 
    WHERE 1=1
";
$params = [];

if(!empty($status_filter)) {
    $sql .= " AND o.status = ?";
    $params[] = $status_filter;
}

if(!empty($driver_filter)) {
    $sql .= " AND o.driver_id = ?";
    $params[] = $driver_filter;
}

if(!empty($date_from)) {
    $sql .= " AND DATE(o.created_at) >= ?";
    $params[] = $date_from;
}

if(!empty($date_to)) {
    $sql .= " AND DATE(o.created_at) <= ?";
    $params[] = $date_to;
}

$sql .= " ORDER BY o.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// جلب قائمة المندوبين للفلتر
$drivers = $pdo->query("SELECT id, full_name FROM users WHERE role = 'driver'")->fetchAll();

// إحصائيات الصفحة
$total_food = 0;
$total_delivery = 0;
$total_all = 0;

foreach($orders as $order) {
    $total_food += $order['order_total'];
    $total_delivery += $order['delivery_fee'];
    $total_all += ($order['order_total'] + $order['delivery_fee']);
}
?>

<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <title>جميع الطلبات - دليفرى الونش</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #f8f9fa;
        }
        
        .sidebar {
            position: fixed;
            right: 0;
            top: 0;
            width: 260px;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
        }
        
        .profile {
            text-align: center;
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .profile .avatar {
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            border: 3px solid white;
        }
        
        .menu {
            list-style: none;
            padding: 20px;
        }
        
        .menu li {
            margin-bottom: 10px;
        }
        
        .menu a {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s;
            gap: 10px;
        }
        
        .menu a:hover {
            background: rgba(255,255,255,0.1);
            transform: translateX(-5px);
        }
        
        .menu a.active {
            background: rgba(255,255,255,0.2);
            border-right: 4px solid white;
        }
        
        .menu .icon {
            font-size: 20px;
            width: 30px;
            text-align: center;
        }
        
        .main-content {
            margin-right: 260px;
            padding: 30px;
        }
        
        .top-bar {
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title h1 {
            color: #333;
            font-size: 24px;
        }
        
        .filter-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .filter-box select, .filter-box input {
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            min-width: 150px;
        }
        
        .filter-box button {
            padding: 10px 20px;
            background: #764ba2;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .summary-stats {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .stat-item {
            background: white;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            flex: 1;
            min-width: 150px;
            text-align: center;
        }
        
        .stat-item h4 {
            color: #666;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .stat-item .value {
            font-size: 20px;
            font-weight: bold;
        }
        
        .food-value { color: #333; }
        .delivery-value { color: #ff9800; }
        .total-value { color: #28a745; }
        
        .orders-table {
            background: white;
            padding: 20px;
            border-radius: 10px;
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1200px;
        }
        
        th {
            background: #f8f9fa;
            padding: 12px;
            text-align: center;
            white-space: nowrap;
        }
        
        td {
            padding: 12px;
            text-align: center;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
            white-space: nowrap;
        }
        
        .status-new { background: #cce5ff; color: #004085; }
        .status-delivered { background: #d4edda; color: #155724; }
        .status-returned { background: #f8d7da; color: #721c24; }
        
        .food-amount { font-weight: bold; }
        .delivery-amount { color: #ff9800; font-weight: bold; }
        .total-amount { color: #28a745; font-weight: bold; }
        
        .table-footer {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar .profile h3,
            .sidebar .profile p,
            .sidebar .menu span {
                display: none;
            }
            
            .main-content {
                margin-right: 70px;
            }
            
            .summary-stats {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="profile">
            <div class="avatar">👨‍💼</div>
            <h3><?php echo $_SESSION['full_name']; ?></h3>
            <p>مدير النظام</p>
        </div>
        
        <ul class="menu">
            <li><a href="index.php"><span class="icon">📊</span><span>لوحة التحكم</span></a></li>
            <li><a href="drivers.php"><span class="icon">👥</span><span>المندوبين</span></a></li>
            <li><a href="customers.php"><span class="icon">👤</span><span>بيانات العملاء</span></a></li>
            <li><a href="daily_report.php"><span class="icon">📈</span><span>التقارير اليومية</span></a></li>
            <li><a href="all_orders.php" class="active"><span class="icon">📦</span><span>جميع الطلبات</span></a></li>
            <li><a href="../logout.php"><span class="icon">🚪</span><span>تسجيل خروج</span></a></li>
        </ul>
    </div>
    
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>جميع الطلبات</h1>
                <p>عرض وتصفية جميع الطلبات مع تفاصيل الطعام والتوصيل</p>
            </div>
        </div>
        
        <form method="GET" class="filter-box">
            <select name="status">
                <option value="">كل الحالات</option>
                <option value="new" <?php echo $status_filter == 'new' ? 'selected' : ''; ?>>جديد</option>
                <option value="delivered" <?php echo $status_filter == 'delivered' ? 'selected' : ''; ?>>تم التسليم</option>
                <option value="returned" <?php echo $status_filter == 'returned' ? 'selected' : ''; ?>>مرتجع</option>
            </select>
            
            <select name="driver">
                <option value="">كل المندوبين</option>
                <?php foreach($drivers as $driver): ?>
                <option value="<?php echo $driver['id']; ?>" <?php echo $driver_filter == $driver['id'] ? 'selected' : ''; ?>>
                    <?php echo $driver['full_name']; ?>
                </option>
                <?php endforeach; ?>
            </select>
            
            <input type="date" name="date_from" value="<?php echo $date_from; ?>" placeholder="من تاريخ">
            <input type="date" name="date_to" value="<?php echo $date_to; ?>" placeholder="إلى تاريخ">
            
            <button type="submit">تصفية</button>
        </form>
        
        <div class="summary-stats">
            <div class="stat-item">
                <h4>إجمالي قيمة الطعام</h4>
                <div class="value food-value"><?php echo number_format($total_food, 2); ?></div>
            </div>
            <div class="stat-item">
                <h4>إجمالي خدمة التوصيل</h4>
                <div class="value delivery-value"><?php echo number_format($total_delivery, 2); ?></div>
            </div>
            <div class="stat-item">
                <h4>الإجمالي الكلي</h4>
                <div class="value total-value"><?php echo number_format($total_all, 2); ?></div>
            </div>
        </div>
        
        <div class="orders-table">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>العميل</th>
                        <th>التليفون</th>
                        <th>العنوان</th>
                        <th>المندوب</th>
                        <th>قيمة الطعام</th>
                        <th>خدمة التوصيل</th>
                        <th>الإجمالي</th>
                        <th>الحالة</th>
                        <th>التاريخ</th>
                        <?php if($status_filter == 'returned'): ?>
                        <th>سبب المرتجع</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($orders as $index => $order): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                        <td dir="ltr"><?php echo htmlspecialchars($order['customer_phone']); ?></td>
                        <td style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" 
                            title="<?php echo htmlspecialchars($order['customer_address']); ?>">
                            <?php echo htmlspecialchars($order['customer_address']); ?>
                        </td>
                        <td><?php echo htmlspecialchars($order['driver_name']); ?></td>
                        <td class="food-amount"><?php echo number_format($order['order_total'], 2); ?></td>
                        <td class="delivery-amount"><?php echo number_format($order['delivery_fee'], 2); ?></td>
                        <td class="total-amount"><?php echo number_format($order['order_total'] + $order['delivery_fee'], 2); ?></td>
                        <td>
                            <span class="status status-<?php echo $order['status']; ?>">
                                <?php echo getStatusText($order['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('Y-m-d', strtotime($order['created_at'])); ?></td>
                        <?php if($status_filter == 'returned'): ?>
                        <td style="max-width: 150px; color: #dc3545;">
                            <?php echo htmlspecialchars($order['return_reason'] ?? 'لا يوجد سبب'); ?>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="table-footer">
                <span>إجمالي عدد الطلبات: <?php echo count($orders); ?></span>
                <span>إجمالي المبالغ: <?php echo number_format($total_all, 2); ?> جنيه</span>
            </div>
        </div>
    </div>
</body>
</html>