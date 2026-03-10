<?php
session_start();

if(isset($_SESSION['user_id'])) {
    if($_SESSION['role'] == 'admin') {
        header("Location: admin/index.php");
    } else {
        header("Location: driver/index.php");
    }
    exit();
}

require_once 'config/db_connection.php';
require_once 'includes/functions.php';

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    if(empty($username) || empty($password)) {
        $error = "من فضلك أدخل اسم المستخدم وكلمة السر";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        // التحقق من كلمة السر (تدعم النص العادي والمشفر)
        if($user) {
            $password_valid = false;
            
            // لو كانت مشفرة
            if(password_verify($password, $user['password'])) {
                $password_valid = true;
            }
            // لو كانت نص عادي
            elseif($password == $user['password']) {
                $password_valid = true;
                // اختياري: تحديثها للمشفر
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update->execute([$hashed, $user['id']]);
            }
            
            if($password_valid) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                
                if($user['role'] == 'admin') {
                    header("Location: admin/index.php");
                } else {
                    header("Location: driver/index.php");
                }
                exit();
            } else {
                $error = "اسم المستخدم أو كلمة السر غير صحيحة";
            }
        } else {
            $error = "اسم المستخدم أو كلمة السر غير صحيحة";
        }
    }
}
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - دليفرى الونش</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .login-box {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
        }
        
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 5px;
            font-size: 32px;
        }
        
        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
            font-size: 15px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
            font-size: 14px;
        }
        
        input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            background: #fafafa;
        }
        
        input:focus {
            outline: none;
            border-color: #764ba2;
            background: white;
            box-shadow: 0 0 0 3px rgba(118, 75, 162, 0.1);
        }
        
        input::placeholder {
            color: #aaa;
            font-size: 14px;
        }
        
        button {
            width: 100%;
            padding: 14px;
            background: #764ba2;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 10px;
        }
        
        button:hover {
            background: #667eea;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            text-align: center;
            border: 1px solid #f5c6cb;
            font-weight: 500;
        }
        
        .footer {
            text-align: center;
            margin-top: 30px;
            color: #999;
            font-size: 13px;
        }
        
        /* تصميم الشعار */
        .logo {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .logo span {
            font-size: 50px;
            color: #764ba2;
        }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="logo">
            <span>🛵</span>
        </div>
        <h1>دليفرى الونش</h1>
        <div class="subtitle">𝐌𝐫. 𝐀𝐡𝐦𝐞𝐝 𝐅𝐚𝐰𝐳𝐢 مدير النظام</div>
        
        <?php if($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>👤 اسم المستخدم</label>
                <input 
                    type="text" 
                    name="username" 
                    placeholder="أدخل اسم المستخدم" 
                    required
                    autocomplete="off"
                >
            </div>
            
            <div class="form-group">
                <label>🔒 كلمة السر</label>
                <input 
                    type="password" 
                    name="password" 
                    placeholder="أدخل كلمة السر" 
                    required
                    autocomplete="off"
                >
            </div>
            
            <button type="submit">دخول</button>
        </form>
        
        <div class="footer">
            <p>© 2024 دليفرى الونش - 𝐌𝐫. 𝐀𝐡𝐦𝐞𝐝 𝐅𝐚𝐰𝐳𝐢  جميع الحقوق محفوظة</p>
        </div>
    </div>
</body>
</html>