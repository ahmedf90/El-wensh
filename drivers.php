<?php
// المسار: C:\xampp\htdocs\delivery\admin\drivers.php

session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once '../config/db_connection.php';
require_once '../includes/functions.php';

// جلب جميع المندوبين مع إحصائياتهم
$stmt = $pdo->query("
    SELECT 
        u.*,
        COUNT(o.id) as total_orders,
        SUM(CASE WHEN o.status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
        SUM(CASE WHEN o.status = 'returned' THEN 1 ELSE 0 END) as returned_orders,
        SUM(CASE WHEN o.status = 'delivered' THEN (o.order_total + o.delivery_fee) ELSE 0 END) as total_collected
    FROM users u
    LEFT JOIN orders o ON u.id = o.driver_id
    WHERE u.role = 'driver'
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$drivers = $stmt->fetchAll();

// رسائل النجاح أو الخطأ
$message = '';
$error = '';

if(isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}
if(isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}
?>

<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المندوبين - دليفرى الونش</title>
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
        
        /* الشريط الجانبي */
        .sidebar {
            position: fixed;
            right: 0;
            top: 0;
            width: 260px;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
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
        
        .profile h3 {
            font-size: 18px;
            margin-bottom: 5px;
        }
        
        .profile p {
            font-size: 14px;
            opacity: 0.8;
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
        
        /* المحتوى الرئيسي */
        .main-content {
            margin-right: 260px;
            padding: 30px;
        }
        
        /* الشريط العلوي */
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
        
        .page-title p {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .add-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            padding: 12px 25px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: bold;
            transition: transform 0.3s;
        }
        
        .add-btn:hover {
            transform: scale(1.05);
        }
        
        /* الرسائل */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* جدول المندوبين */
        .drivers-table {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .table-header h2 {
            color: #333;
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .badge {
            background: #764ba2;
            color: white;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #f8f9fa;
            padding: 15px;
            text-align: center;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }
        
        td {
            padding: 15px;
            text-align: center;
            border-bottom: 1px solid #f0f0f0;
            font-size: 14px;
        }
        
        .driver-info {
            display: flex;
            align-items: center;
            gap: 10px;
            justify-content: center;
        }
        
        .driver-avatar {
            width: 35px;
            height: 35px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
        
        .driver-name {
            font-weight: bold;
            color: #333;
        }
        
        .driver-username {
            font-size: 12px;
            color: #666;
        }
        
        .stat-number {
            font-weight: bold;
            color: #333;
        }
        
        .stat-label {
            font-size: 11px;
            color: #666;
        }
        
        .collected {
            color: #28a745;
            font-weight: bold;
        }
        
        .actions {
            display: flex;
            gap: 8px;
            justify-content: center;
        }
        
        .btn-edit {
            background: #ffc107;
            color: #333;
            text-decoration: none;
            padding: 6px 12px;
            border-radius: 5px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
            text-decoration: none;
            padding: 6px 12px;
            border-radius: 5px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 3px;
            border: none;
            cursor: pointer;
        }
        
        .no-data {
            text-align: center;
            padding: 50px;
            color: #999;
        }
        
        /* نافذة إضافة مندوب */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
            z-index: 2000;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 500px;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .modal-header h3 {
            color: #333;
            font-size: 20px;
        }
        
        .close-btn {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #666;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #764ba2;
        }
        
        .submit-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar .profile h3,
            .sidebar .profile p,
            .sidebar .menu span:not(.icon) {
                display: none;
            }
            
            .main-content {
                margin-right: 70px;
            }
            
            table {
                font-size: 12px;
            }
            
            th, td {
                padding: 10px 5px;
            }
            
            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- الشريط الجانبي -->
    <div class="sidebar">
        <div class="profile">
            <div class="avatar">👨‍💼</div>
            <h3><?php echo $_SESSION['full_name']; ?></h3>
            <p>مدير النظام</p>
        </div>
        
        <ul class="menu">
            <li>
                <a href="index.php">
                    <span class="icon">📊</span>
                    <span>لوحة التحكم</span>
                </a>
            </li>
            <li>
                <a href="drivers.php" class="active">
                    <span class="icon">👥</span>
                    <span>المندوبين</span>
                </a>
            </li>
            <li>
                <a href="customers.php">
                    <span class="icon">👤</span>
                    <span>بيانات العملاء</span>
                </a>
            </li>
            <li>
                <a href="daily_report.php">
                    <span class="icon">📈</span>
                    <span>التقارير اليومية</span>
                </a>
            </li>
            <li>
                <a href="all_orders.php">
                    <span class="icon">📦</span>
                    <span>جميع الطلبات</span>
                </a>
            </li>
            <li>
                <a href="../logout.php">
                    <span class="icon">🚪</span>
                    <span>تسجيل خروج</span>
                </a>
            </li>
        </ul>
    </div>
    
    <!-- المحتوى الرئيسي -->
    <div class="main-content">
        <!-- الشريط العلوي -->
        <div class="top-bar">
            <div class="page-title">
                <h1>إدارة المندوبين</h1>
                <p>عرض وإضافة وتعديل بيانات المندوبين</p>
            </div>
            <a href="#" class="add-btn" onclick="openModal()">
                <span>+</span> إضافة مندوب جديد
            </a>
        </div>
        
        <!-- الرسائل -->
        <?php if($message): ?>
        <div class="alert alert-success">
            <span>✅</span>
            <?php echo $message; ?>
        </div>
        <?php endif; ?>
        
        <?php if($error): ?>
        <div class="alert alert-error">
            <span>❌</span>
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <!-- جدول المندوبين -->
        <div class="drivers-table">
            <div class="table-header">
                <h2>📋 قائمة المندوبين <span class="badge"><?php echo count($drivers); ?></span></h2>
            </div>
            
            <?php if(count($drivers) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>المندوب</th>
                        <th>اسم المستخدم</th>
                        <th>إجمالي الطلبات</th>
                        <th>تم التسليم</th>
                        <th>مرتجعات</th>
                        <th>إجمالي التحصيل</th>
                        <th>تاريخ التسجيل</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($drivers as $driver): ?>
                    <tr>
                        <td>
                            <div class="driver-info">
                                <div class="driver-avatar">
                                    <?php echo substr($driver['full_name'], 0, 1); ?>
                                </div>
                                <div>
                                    <div class="driver-name"><?php echo $driver['full_name']; ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?php echo $driver['username']; ?></td>
                        <td>
                            <div class="stat-number"><?php echo $driver['total_orders'] ?? 0; ?></div>
                            <div class="stat-label">طلب</div>
                        </td>
                        <td>
                            <div class="stat-number" style="color: #28a745;"><?php echo $driver['delivered_orders'] ?? 0; ?></div>
                        </td>
                        <td>
                            <div class="stat-number" style="color: #dc3545;"><?php echo $driver['returned_orders'] ?? 0; ?></div>
                        </td>
                        <td>
                            <div class="collected"><?php echo number_format($driver['total_collected'] ?? 0, 2); ?></div>
                        </td>
                        <td><?php echo date('Y-m-d', strtotime($driver['created_at'])); ?></td>
                        <td>
                            <div class="actions">
                                <a href="edit_driver.php?id=<?php echo $driver['id']; ?>" class="btn-edit">✏️ تعديل</a>
                                <a href="delete_driver.php?id=<?php echo $driver['id']; ?>" class="btn-delete" onclick="return confirm('هل أنت متأكد من حذف هذا المندوب؟')">🗑️ حذف</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-data">
                <p>لا يوجد مندوبين حتى الآن</p>
                <p style="font-size: 13px; margin-top: 10px;">اضغط على "إضافة مندوب جديد" لإضافة أول مندوب</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- نافذة إضافة مندوب -->
    <div id="addDriverModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>➕ إضافة مندوب جديد</h3>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            
            <form action="add_driver.php" method="POST">
                <div class="form-group">
                    <label>الاسم بالكامل</label>
                    <input type="text" name="full_name" required placeholder="مثال: أحمد محمد السيد">
                </div>
                
                <div class="form-group">
                    <label>اسم المستخدم</label>
                    <input type="text" name="username" required placeholder="مثال: ahmed123">
                </div>
                
                <div class="form-group">
                    <label>كلمة السر</label>
                    <input type="password" name="password" required placeholder="كلمة سر قوية">
                </div>
                
                <button type="submit" class="submit-btn">حفظ المندوب</button>
            </form>
        </div>
    </div>
    
    <script>
        function openModal() {
            document.getElementById('addDriverModal').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('addDriverModal').style.display = 'none';
        }
        
        // إغلاق النافذة عند الضغط خارجها
        window.onclick = function(event) {
            let modal = document.getElementById('addDriverModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>