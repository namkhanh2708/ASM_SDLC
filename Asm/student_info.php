<?php
session_start();
include "db.php";

// Check login
if(!isset($_SESSION["username"])){
    header("Location: login.php");
    exit;
}

// Check student role
if(!in_array("student", $_SESSION["roles"])){
    echo "<script>alert('This page is for students only!'); window.location='index.php';</script>";
    exit;
}

$user_id = $_SESSION["id"];

// Get student information - Optimized query
$student_sql = "SELECT * FROM students WHERE user_id = '$user_id' LIMIT 1";
$student_result = mysqli_query($conn, $student_sql);
$student = mysqli_fetch_assoc($student_result);

if(!$student){
    echo "<script>alert('Student information not found!'); window.location='index.php';</script>";
    exit;
}

// Get class information - Using LEFT JOIN for optimization
$class_sql = "
SELECT c.*, COUNT(cs.student_id) as total_students
FROM classes c
LEFT JOIN class_students cs ON c.class_id = cs.class_id
WHERE cs.student_id = '{$student['student_id']}'
GROUP BY c.class_id
LIMIT 1
";
$class_result = mysqli_query($conn, $class_sql);
$class = mysqli_fetch_assoc($class_result);

// Get recent attendance history - Limit to 5 records
$attendance_sql = "
SELECT a.*, c.class_name
FROM attendance a
LEFT JOIN classes c ON a.class_id = c.class_id
WHERE a.student_id = '{$student['student_id']}' 
ORDER BY a.date DESC 
LIMIT 5
";
$attendance_result = mysqli_query($conn, $attendance_sql);

// Attendance statistics
$stats_sql = "
SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count
FROM attendance 
WHERE student_id = '{$student['student_id']}'
";
$stats_result = mysqli_query($conn, $stats_sql);
$stats = mysqli_fetch_assoc($stats_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<title>Student Information - <?= htmlspecialchars($student['full_name']) ?></title>
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
        background: linear-gradient(135deg, #fff7f0 0%, #ffe8d9 100%);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        min-height: 100vh;
        padding: 20px;
    }

    .container { max-width: 1200px; margin: 0 auto; }

    /* Header */
    .header {
        background: linear-gradient(135deg, #ff7a18, #ff944d);
        border-radius: 20px;
        padding: 30px;
        margin-bottom: 30px;
        color: white;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(255,122,24,0.3);
    }

    .header::before {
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
        0%, 100% { transform: translateX(-30%) translateY(-30%); }
        50% { transform: translateX(30%) translateY(30%); }
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(255,255,255,0.2);
        color: white;
        text-decoration: none;
        padding: 8px 16px;
        border-radius: 10px;
        margin-bottom: 20px;
        transition: all 0.2s;
        font-size: 14px;
        cursor: pointer;
    }

    .back-link:hover {
        background: rgba(255,255,255,0.3);
        transform: translateX(-5px);
    }

    .profile-header {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: 25px;
        flex-wrap: wrap;
    }

    .avatar {
        width: 100px;
        height: 100px;
        background: rgba(255,255,255,0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 48px;
        border: 3px solid white;
    }

    .profile-info h1 { font-size: 28px; margin-bottom: 10px; }
    .profile-info .student-id { font-size: 16px; opacity: 0.9; }

    /* Stats Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border-radius: 16px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        transition: all 0.2s;
    }

    .stat-card:hover { transform: translateY(-3px); box-shadow: 0 10px 30px rgba(255,122,24,0.15); }
    .stat-icon { font-size: 36px; margin-bottom: 10px; }
    .stat-value { font-size: 28px; font-weight: 700; color: #ff7a18; margin-bottom: 5px; }
    .stat-label { color: #666; font-size: 14px; }

    /* Cards */
    .card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        margin-bottom: 30px;
        overflow: hidden;
    }

    .card-header {
        background: #fff7f0;
        padding: 20px 25px;
        border-bottom: 2px solid #ff7a18;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .card-header .icon { font-size: 24px; }
    .card-header h2 { font-size: 20px; color: #333; font-weight: 600; }
    .card-content { padding: 25px; }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
    }

    .info-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 12px;
        background: #fafafa;
        border-radius: 12px;
    }

    .info-label { font-weight: 600; color: #666; min-width: 120px; font-size: 14px; }
    .info-value { color: #333; font-size: 15px; }

    .class-card {
        background: linear-gradient(135deg, #fff7f0, #ffe8d9);
        border-radius: 16px;
        padding: 20px;
        text-align: center;
    }

    .class-name { font-size: 24px; font-weight: 700; color: #ff7a18; margin-bottom: 10px; }

    .attendance-table {
        width: 100%;
        border-collapse: collapse;
    }

    .attendance-table th {
        background: #ff7a18;
        color: white;
        padding: 12px;
        text-align: left;
    }

    .attendance-table td {
        padding: 12px;
        border-bottom: 1px solid #f0f0f0;
    }

    .attendance-table tr:hover { background: #fff7f0; }

    .status-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
    }

    .status-present { background: #d4edda; color: #28a745; }
    .status-absent { background: #f8d7da; color: #dc3545; }

    .empty-state { text-align: center; padding: 40px; color: #999; }

    @media (max-width: 768px) {
        body { padding: 15px; }
        .profile-header { flex-direction: column; text-align: center; }
        .info-item { flex-direction: column; text-align: center; gap: 8px; }
        .info-label { min-width: auto; }
        .attendance-table { font-size: 13px; }
        .attendance-table th, .attendance-table td { padding: 8px; }
    }

    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .card, .stat-card { animation: fadeInUp 0.3s ease-out; }
</style>
</head>

<body>

<div class="container">
    <!-- Header -->
    <div class="header">
        <a href="index.php" class="back-link">
            ⬅ Back to Home
        </a>
        <div class="profile-header">
            <div class="avatar">👨‍🎓</div>
            <div class="profile-info">
                <h1><?= htmlspecialchars($student['full_name']) ?></h1>
                <div class="student-id">Student ID: <?= $student['student_id'] ?></div>
                <div class="student-id">Email: <?= htmlspecialchars($student['email']) ?></div>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">📚</div>
            <div class="stat-value"><?= $class ? 1 : 0 ?></div>
            <div class="stat-label">Enrolled Classes</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">✅</div>
            <div class="stat-value"><?= $stats['present_count'] ?? 0 ?></div>
            <div class="stat-label">Days Present</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">❌</div>
            <div class="stat-value"><?= $stats['absent_count'] ?? 0 ?></div>
            <div class="stat-label">Days Absent</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📊</div>
            <div class="stat-value">
                <?php 
                $total = ($stats['total'] ?? 0);
                if($total > 0){
                    $percentage = round(($stats['present_count'] / $total) * 100);
                    echo $percentage . '%';
                } else {
                    echo '0%';
                }
                ?>
            </div>
            <div class="stat-label">Attendance Rate</div>
        </div>
    </div>

    <!-- Class Information -->
    <div class="card">
        <div class="card-header">
            <div class="icon">🏫</div>
            <h2>My Class</h2>
        </div>
        <div class="card-content">
            <?php if($class): ?>
                <div class="class-card">
                    <div class="class-name"><?= htmlspecialchars($class['class_name']) ?></div>
                    <div class="info-grid" style="margin-top: 20px;">
                        <div class="info-item">
                            <span class="info-label">Class Code:</span>
                            <span class="info-value"><?= $class['class_id'] ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Total Students:</span>
                            <span class="info-value"><?= $class['total_students'] ?> students</span>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div style="font-size: 48px; margin-bottom: 10px;">🏫</div>
                    <p>You haven't been assigned to any class yet</p>
                    <p style="font-size: 13px; margin-top: 10px;">Please contact the academic office for assistance</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Attendance History -->
    <div class="card">
        <div class="card-header">
            <div class="icon">📊</div>
            <h2>Recent Attendance History</h2>
        </div>
        <div class="card-content">
            <?php if(mysqli_num_rows($attendance_result) > 0): ?>
                <table class="attendance-table">
                    <thead>
                        <tr><th>Date</th><th>Status</th><th>Class</th></tr>
                    </thead>
                    <tbody>
                        <?php while($att = mysqli_fetch_assoc($attendance_result)): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($att['date'])) ?></td>
                            <td><span class="status-badge <?= $att['status'] == 'present' ? 'status-present' : 'status-absent' ?>">
                                <?= $att['status'] == 'present' ? '✅ Present' : '❌ Absent' ?>
                            </span></td>
                            <td><?= htmlspecialchars($att['class_name'] ?? 'N/A') ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <div style="font-size: 48px; margin-bottom: 10px;">📊</div>
                    <p>No attendance data available</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>