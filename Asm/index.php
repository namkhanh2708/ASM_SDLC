<?php
session_start();

if(!isset($_SESSION["username"])){
    header("Location: login.php");
    exit;
}

include "db.php";

$isStudent = in_array("student", $_SESSION["roles"]);
$student_info = null;

if($isStudent){
    $user_id = $_SESSION["id"];
    $student_sql = "SELECT * FROM students WHERE user_id = '$user_id'";
    $student_result = mysqli_query($conn, $student_sql);
    $student_info = mysqli_fetch_assoc($student_result);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Portal - Student Management System</title>
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: linear-gradient(135deg, #fff7f0 0%, #ffe8d9 100%);
        min-height: 100vh;
        overflow-x: hidden;
    }

    .bg-animation {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 0;
        overflow: hidden;
    }

    .bg-animation .circle {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 122, 24, 0.05);
        animation: float 20s infinite ease-in-out;
    }

    .bg-animation .circle:nth-child(1) {
        width: 300px;
        height: 300px;
        top: -100px;
        left: -100px;
        animation-delay: 0s;
    }

    .bg-animation .circle:nth-child(2) {
        width: 500px;
        height: 500px;
        bottom: -200px;
        right: -100px;
        animation-delay: 5s;
    }

    .bg-animation .circle:nth-child(3) {
        width: 200px;
        height: 200px;
        top: 50%;
        left: 50%;
        animation-delay: 10s;
    }

    @keyframes float {
        0%, 100% {
            transform: translateY(0) rotate(0deg);
        }
        50% {
            transform: translateY(-30px) rotate(180deg);
        }
    }

    .dashboard {
        position: relative;
        z-index: 1;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    .top-nav {
        background: white;
        box-shadow: 0 2px 20px rgba(0,0,0,0.08);
        padding: 0 40px;
        position: sticky;
        top: 0;
        z-index: 100;
    }

    .nav-container {
        max-width: 1400px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
        height: 70px;
    }

    .logo-area {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .logo-icon {
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, #ff7a18, #ffb347);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        box-shadow: 0 4px 10px rgba(255,122,24,0.3);
    }

    .logo-text {
        font-size: 22px;
        font-weight: 700;
        background: linear-gradient(135deg, #ff7a18, #ffb347);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .user-info {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .user-avatar {
        width: 45px;
        height: 45px;
        background: linear-gradient(135deg, #ff7a18, #ffb347);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: bold;
        font-size: 18px;
        box-shadow: 0 4px 10px rgba(255,122,24,0.3);
    }

    .user-welcome {
        text-align: right;
    }

    .user-greeting {
        font-size: 12px;
        color: #999;
    }

    .user-name {
        font-size: 16px;
        font-weight: 600;
        color: #333;
    }

    .logout-btn {
        background: none;
        border: none;
        color: #ff7a18;
        cursor: pointer;
        font-size: 20px;
        padding: 8px;
        border-radius: 8px;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        gap: 5px;
        text-decoration: none;
    }

    .logout-btn:hover {
        background: #fff7f0;
        transform: translateX(3px);
    }

    .main-content {
        flex: 1;
        max-width: 1400px;
        margin: 0 auto;
        padding: 40px;
        width: 100%;
    }

    .hero-section {
        background: linear-gradient(135deg, #ff7a18, #ff944d);
        border-radius: 24px;
        padding: 50px;
        margin-bottom: 50px;
        color: white;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(255,122,24,0.3);
    }

    .hero-section::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        animation: shine 15s infinite;
    }

    @keyframes shine {
        0%, 100% {
            transform: translateX(-30%) translateY(-30%);
        }
        50% {
            transform: translateX(30%) translateY(30%);
        }
    }

    .hero-title {
        font-size: 36px;
        font-weight: 700;
        margin-bottom: 15px;
        position: relative;
        z-index: 1;
    }

    .hero-subtitle {
        font-size: 16px;
        opacity: 0.95;
        position: relative;
        z-index: 1;
    }

    .role-badge {
        display: inline-block;
        padding: 4px 12px;
        background: rgba(255,255,255,0.2);
        color: white;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
        margin-top: 10px;
        position: relative;
        z-index: 1;
    }

    .menu-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 25px;
        margin-bottom: 50px;
    }

    .menu-card {
        background: white;
        border-radius: 20px;
        padding: 30px;
        text-decoration: none;
        color: inherit;
        transition: all 0.3s;
        border: 1px solid rgba(255,122,24,0.1);
        position: relative;
        overflow: hidden;
        display: block;
    }

    .menu-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 4px;
        background: linear-gradient(90deg, #ff7a18, #ffb347);
        transform: scaleX(0);
        transition: transform 0.3s;
    }

    .menu-card:hover::before {
        transform: scaleX(1);
    }

    .menu-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(255,122,24,0.15);
        border-color: rgba(255,122,24,0.3);
    }

    .menu-icon {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #fff7f0, #ffe8d9);
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        margin-bottom: 20px;
    }

    .menu-title {
        font-size: 20px;
        font-weight: 600;
        color: #333;
        margin-bottom: 10px;
    }

    .menu-desc {
        font-size: 14px;
        color: #999;
        line-height: 1.5;
    }

    .menu-arrow {
        position: absolute;
        bottom: 20px;
        right: 20px;
        color: #ff7a18;
        font-size: 20px;
        opacity: 0;
        transition: all 0.3s;
    }

    .menu-card:hover .menu-arrow {
        opacity: 1;
        transform: translateX(5px);
    }

    .footer {
        background: white;
        padding: 20px 40px;
        text-align: center;
        color: #999;
        font-size: 14px;
        border-top: 1px solid #f0f0f0;
    }

    @media (max-width: 768px) {
        .top-nav {
            padding: 0 20px;
        }
        .main-content {
            padding: 20px;
        }
        .hero-section {
            padding: 30px;
        }
        .hero-title {
            font-size: 24px;
        }
        .user-welcome {
            display: none;
        }
        .menu-grid {
            grid-template-columns: 1fr;
        }
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .menu-card, .hero-section {
        animation: fadeInUp 0.6s ease-out forwards;
    }

    .menu-card:nth-child(1) { animation-delay: 0.1s; }
    .menu-card:nth-child(2) { animation-delay: 0.2s; }
    .menu-card:nth-child(3) { animation-delay: 0.3s; }
    .menu-card:nth-child(4) { animation-delay: 0.4s; }
</style>
</head>

<body>

<div class="bg-animation">
    <div class="circle"></div>
    <div class="circle"></div>
    <div class="circle"></div>
</div>

<div class="dashboard">
    <div class="top-nav">
        <div class="nav-container">
            <div class="logo-area">
                <div class="logo-icon">🎓</div>
                <div class="logo-text">Student Portal</div>
            </div>
            <div class="user-info">
                <div class="user-welcome">
                    <div class="user-greeting">Welcome,</div>
                    <div class="user-name"><?= htmlspecialchars($_SESSION["username"]) ?></div>
                </div>
                <div class="user-avatar">
                    <?= strtoupper(substr($_SESSION["username"], 0, 1)) ?>
                </div>
                <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">
                    🚪
                </a>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="hero-section">
            <h1 class="hero-title">
                <?php if($isStudent && $student_info): ?>
                    Welcome <?= htmlspecialchars($student_info['full_name']) ?> 👋
                <?php else: ?>
                    Welcome to the Student Management System
                <?php endif; ?>
            </h1>
            <p class="hero-subtitle">
                <?php if($isStudent): ?>
                    Track your personal information, classes, and attendance easily
                <?php else: ?>
                    Manage classes, students, and attendance efficiently
                <?php endif; ?>
            </p>
            <?php 
            $role_names = [
                'admin' => 'Administrator',
                'giao_vien' => 'Teacher',
                'phong_giao_vu' => 'Academic Affairs',
                'student' => 'Student'
            ];
            $user_roles = $_SESSION["roles"];
            $display_roles = array_intersect_key($role_names, array_flip($user_roles));
            if(!empty($display_roles)):
            ?>
            <div class="role-badge">
                👑 Role: <?= implode(', ', $display_roles) ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="menu-grid">
            <?php if ($isStudent): ?>
                <a href="student_info.php" class="menu-card">
                    <div class="menu-icon">👤</div>
                    <h3 class="menu-title">Personal Information</h3>
                    <p class="menu-desc">View your detailed information and enrolled classes</p>
                    <div class="menu-arrow">→</div>
                </a>
                
                <a href="view_my_attendance.php" class="menu-card">
                    <div class="menu-icon">📊</div>
                    <h3 class="menu-title">View Attendance</h3>
                    <p class="menu-desc">Track your attendance history</p>
                    <div class="menu-arrow">→</div>
                </a>
                
                <a href="view_my_class.php" class="menu-card">
                    <div class="menu-icon">🏫</div>
                    <h3 class="menu-title">My Classes</h3>
                    <p class="menu-desc">View class information and schedule</p>
                    <div class="menu-arrow">→</div>
                </a>

            <?php else: ?>
                <?php if (in_array("admin", $_SESSION["roles"]) || in_array("giao_vien", $_SESSION["roles"]) || in_array("phong_giao_vu", $_SESSION["roles"])): ?>
                
                <a href="manage_classes.php" class="menu-card">
                    <div class="menu-icon">🏫</div>
                    <h3 class="menu-title">Manage Classes</h3>
                    <p class="menu-desc">Add, edit, delete and view class lists</p>
                    <div class="menu-arrow">→</div>
                </a>

                <a href="manage_students.php" class="menu-card">
                    <div class="menu-icon">👨‍🎓</div>
                    <h3 class="menu-title">Manage Students</h3>
                    <p class="menu-desc">Manage student information in the system</p>
                    <div class="menu-arrow">→</div>
                </a>

                <?php endif; ?>

                <?php if (in_array("admin", $_SESSION["roles"])): ?>

                <a href="manage_roles.php" class="menu-card">
                    <div class="menu-icon">🔐</div>
                    <h3 class="menu-title">Manage Roles</h3>
                    <p class="menu-desc">Assign permissions and manage user roles</p>
                    <div class="menu-arrow">→</div>
                </a>

                <a href="manage_users.php" class="menu-card">
                    <div class="menu-icon">👥</div>
                    <h3 class="menu-title">Manage Users</h3>
                    <p class="menu-desc">Manage system user accounts</p>
                    <div class="menu-arrow">→</div>
                </a>

                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="footer">
        <p>&copy; 2024 Student Portal - Student Management System</p>
    </div>
</div>

</body>
</html>