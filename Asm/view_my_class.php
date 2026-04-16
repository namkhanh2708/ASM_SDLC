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

// Get class information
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

// Get list of students in class (if any)
$students_in_class = [];
if($class){
    $students_sql = "
    SELECT s.*
    FROM students s
    JOIN class_students cs ON s.student_id = cs.student_id
    WHERE cs.class_id = '{$class['class_id']}'
    ORDER BY s.student_id
    ";
    $students_in_class_result = mysqli_query($conn, $students_sql);
}

// Get attendance history
$attendance_sql = "
SELECT * FROM attendance 
WHERE student_id = '{$student['student_id']}' 
AND class_id = '{$class['class_id']}'
ORDER BY date DESC
LIMIT 10
";
$attendance_result = mysqli_query($conn, $attendance_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Class</title>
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

    .class-header { text-align: center; }
    .class-name { font-size: 32px; font-weight: 700; margin-bottom: 10px; }

    .class-meta {
        display: flex;
        justify-content: center;
        gap: 20px;
        flex-wrap: wrap;
        margin-top: 15px;
    }

    .meta-item {
        display: flex;
        align-items: center;
        gap: 8px;
        background: rgba(255,255,255,0.2);
        padding: 5px 15px;
        border-radius: 20px;
        font-size: 14px;
    }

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

    .student-table {
        width: 100%;
        border-collapse: collapse;
    }

    .student-table th {
        background: #ff7a18;
        color: white;
        padding: 12px;
        text-align: left;
    }

    .student-table td {
        padding: 12px;
        border-bottom: 1px solid #f0f0f0;
    }

    .student-table tr:hover { background: #fff7f0; }

    .status-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
    }

    .status-present { background: #d4edda; color: #28a745; }
    .status-absent { background: #f8d7da; color: #dc3545; }

    .empty-state { text-align: center; padding: 60px; color: #999; }
    .empty-state .icon { font-size: 64px; margin-bottom: 20px; }

    @media (max-width: 768px) {
        body { padding: 15px; }
        .class-name { font-size: 24px; }
        .student-table { font-size: 13px; }
        .student-table th, .student-table td { padding: 8px; }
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
            ⬅ Back to Home
        </a>
        <?php if($class): ?>
        <div class="class-header">
            <div class="class-name">🏫 <?= htmlspecialchars($class['class_name']) ?></div>
            <div class="class-meta">
                <div class="meta-item">🆔 Class ID: <?= $class['class_id'] ?></div>
                <div class="meta-item">👨‍🎓 Class Size: <?= $class['total_students'] ?> students</div>
            </div>
        </div>
        <?php else: ?>
        <div class="class-header">
            <div class="class-name">🏫 No class assigned</div>
        </div>
        <?php endif; ?>
    </div>

    <?php if($class): ?>
    <!-- List of students in class -->
    <div class="card">
        <div class="card-header">
            <div class="icon">👨‍🎓</div>
            <h2>Students in Class</h2>
        </div>
        <div class="card-content">
            <table class="student-table">
                <thead><tr><th>No.</th><th>Student ID</th><th>Full Name</th><th>Email</th></tr></thead>
                <tbody>
                    <?php 
                    $stt = 1;
                    while($student_row = mysqli_fetch_assoc($students_in_class_result)): 
                    ?>
                    <tr>
                        <td><?= $stt++ ?></td>
                        <td><?= $student_row['student_id'] ?></td>
                        <td><?= htmlspecialchars($student_row['full_name']) ?></td>
                        <td><?= htmlspecialchars($student_row['email']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Attendance history -->
    <div class="card">
        <div class="card-header">
            <div class="icon">📊</div>
            <h2>My Attendance History</h2>
        </div>
        <div class="card-content">
            <?php if(mysqli_num_rows($attendance_result) > 0): ?>
                <table class="student-table">
                    <thead><tr><th>Date</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php while($att = mysqli_fetch_assoc($attendance_result)): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($att['date'])) ?></td>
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
    <?php else: ?>
    <div class="card">
        <div class="card-content">
            <div class="empty-state">
                <div class="icon">🏫</div>
                <h3>You haven't been assigned to any class yet</h3>
                <p>Please contact the academic office for assistance</p>
                <a href="index.php" style="display: inline-block; margin-top: 20px; color: #ff7a18;">← Back to Home</a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

</body>
</html>