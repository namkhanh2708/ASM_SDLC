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

// Get student information
$student_sql = "SELECT * FROM students WHERE user_id = '$user_id' LIMIT 1";
$student_result = mysqli_query($conn, $student_sql);
$student = mysqli_fetch_assoc($student_result);

if(!$student){
    echo "<script>alert('Student information not found!'); window.location='index.php';</script>";
    exit;
}

// Get all attendance records for the student
$attendance_sql = "
SELECT a.*, c.class_name
FROM attendance a
LEFT JOIN classes c ON a.class_id = c.class_id
WHERE a.student_id = '{$student['student_id']}'
ORDER BY a.date DESC
LIMIT 20
";
$attendance_result = mysqli_query($conn, $attendance_sql);

// Monthly statistics
$monthly_stats = [];
$stats_sql = "
SELECT 
    DATE_FORMAT(date, '%Y-%m') as month,
    COUNT(*) as total,
    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count
FROM attendance 
WHERE student_id = '{$student['student_id']}'
GROUP BY DATE_FORMAT(date, '%Y-%m')
ORDER BY month DESC
LIMIT 6
";
$stats_result = mysqli_query($conn, $stats_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Attendance History - <?= htmlspecialchars($student['full_name']) ?></title>
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
        background: linear-gradient(135deg, #fff7f0 0%, #ffe8d9 100%);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        min-height: 100vh;
        padding: 20px;
    }

    .container { max-width: 1200px; margin: 0 auto; }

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

    .page-title { text-align: center; }
    .page-title h1 { font-size: 32px; margin-bottom: 10px; }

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

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 20px;
    }

    .stat-item {
        background: #fafafa;
        padding: 15px;
        border-radius: 12px;
        text-align: center;
    }

    .stat-month { font-weight: 600; color: #ff7a18; margin-bottom: 10px; }
    .stat-detail { display: flex; justify-content: center; gap: 20px; font-size: 14px; }
    .stat-present { color: #28a745; }
    .stat-absent { color: #dc3545; }

    .empty-state { text-align: center; padding: 60px; color: #999; }
    .empty-state .icon { font-size: 64px; margin-bottom: 20px; }

    @media (max-width: 768px) {
        body { padding: 15px; }
        .page-title h1 { font-size: 24px; }
        .attendance-table { font-size: 13px; }
        .attendance-table th, .attendance-table td { padding: 8px; }
        .stats-grid { grid-template-columns: 1fr; }
    }

    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .card { animation: fadeInUp 0.3s ease-out; }
</style>
</head>

<body>

<div class="container">
    <div class="header">
        <a href="index.php" class="back-link">
            ⬅ Back to Dashboard
        </a>
        <div class="page-title">
            <h1>📊 Attendance History</h1>
            <p><?= htmlspecialchars($student['full_name']) ?> (Student ID: <?= $student['student_id'] ?>)</p>
        </div>
    </div>

    <?php if(mysqli_num_rows($stats_result) > 0): ?>
    <div class="card">
        <div class="card-header">
            <div class="icon">📈</div>
            <h2>Monthly Statistics</h2>
        </div>
        <div class="card-content">
            <div class="stats-grid">
                <?php while($stat = mysqli_fetch_assoc($stats_result)): 
                    $month_name = date('m/Y', strtotime($stat['month'] . '-01'));
                    $percentage = round(($stat['present_count'] / $stat['total']) * 100);
                ?>
                <div class="stat-item">
                    <div class="stat-month"><?= $month_name ?></div>
                    <div class="stat-detail">
                        <span class="stat-present">✅ <?= $stat['present_count'] ?></span>
                        <span class="stat-absent">❌ <?= $stat['absent_count'] ?></span>
                        <span>📊 <?= $percentage ?>%</span>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <div class="icon">📋</div>
            <h2>Attendance Details</h2>
        </div>
        <div class="card-content">
            <?php if(mysqli_num_rows($attendance_result) > 0): ?>
                <table class="attendance-table">
                    <thead><tr><th>Date</th><th>Class</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php while($att = mysqli_fetch_assoc($attendance_result)): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($att['date'])) ?></td>
                            <td><?= htmlspecialchars($att['class_name'] ?? 'N/A') ?></span></td>
                            <td><span class="status-badge <?= $att['status'] == 'present' ? 'status-present' : 'status-absent' ?>">
                                <?= $att['status'] == 'present' ? '✅ Present' : '❌ Absent' ?>
                            </span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state"><div class="icon">📊</div><p>No attendance data available</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>