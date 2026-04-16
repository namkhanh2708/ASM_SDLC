<?php
session_start();
include "db.php";

/* ===== GET ROLES ===== */
$roles = $_SESSION["roles"] ?? [];
$isTeacher = in_array("giao_vien", $roles);
$isAdmin = in_array("admin", $roles);
$isGiaoVu = in_array("phong_giao_vu", $roles);
$isStudent = in_array("student", $roles);

/* ===== GET CLASS ID ===== */
$class_id = $_GET["id"] ?? 0;

/* ===== GET CLASS INFORMATION ===== */
$class_sql = "SELECT * FROM classes WHERE class_id = '$class_id'";
$class_result = mysqli_query($conn, $class_sql);
$class_info = mysqli_fetch_assoc($class_result);

if(!$class_info) {
    echo "<script>alert('Class not found!'); window.location='manage_classes.php';</script>";
    exit;
}

/* ===============================
   REMOVE STUDENT FROM CLASS
================================ */
if(isset($_GET["remove_student"])){
    $student_id = $_GET["remove_student"];
    $sql = "DELETE FROM class_students WHERE class_id='$class_id' AND student_id='$student_id'";
    mysqli_query($conn, $sql);
    echo "<script>alert('Student removed from class!'); window.location='view_class.php?id=$class_id';</script>";
    exit;
}

/* ===============================
   ADD STUDENT
================================ */
if(isset($_POST["add_student"])){
    $student_id = trim($_POST["student_id"]);
    
    // Check if student exists
    $check = "SELECT * FROM students WHERE student_id='$student_id'";
    $check_result = mysqli_query($conn, $check);
    
    if(!$check_result || mysqli_num_rows($check_result) == 0){
        $error = "Student ID does not exist!";
    } else {
        // Check for duplicate
        $check2 = "SELECT * FROM class_students WHERE class_id='$class_id' AND student_id='$student_id'";
        $result2 = mysqli_query($conn, $check2);
        
        if(mysqli_num_rows($result2) > 0){
            $error = "Student is already in the class!";
        } else {
            $sql = "INSERT INTO class_students(class_id, student_id) VALUES('$class_id', '$student_id')";
            mysqli_query($conn, $sql);
            $success = "Student added successfully!";
            // Refresh to update the list
            echo "<script>setTimeout(function(){ window.location.href='view_class.php?id=$class_id'; }, 1000);</script>";
        }
    }
}

/* ===============================
   GET STUDENTS IN CLASS
================================ */
$sql = "
SELECT students.*
FROM students
JOIN class_students ON students.student_id = class_students.student_id
WHERE class_students.class_id='$class_id'
ORDER BY students.student_id ASC
";
$result = mysqli_query($conn, $sql);

/* ===============================
   SAVE ATTENDANCE
================================ */
if(isset($_POST["save_attendance"])){
    if(isset($_POST["attendance"])){
        $date = date("Y-m-d");
        $count = 0;
        
        // Delete all attendance for today before saving new one
        $delete_sql = "DELETE FROM attendance WHERE class_id='$class_id' AND date='$date'";
        mysqli_query($conn, $delete_sql);
        
        foreach($_POST["attendance"] as $student_id => $status){
            $sql = "INSERT INTO attendance(class_id, student_id, date, status) VALUES('$class_id', '$student_id', '$date', '$status')";
            if(mysqli_query($conn, $sql)){
                $count++;
            }
        }
        
        if($count > 0){
            $success = "Successfully recorded attendance for $count students!";
            // Refresh to show badge instead of select
            echo "<script>setTimeout(function(){ window.location.href='view_class.php?id=$class_id'; }, 1500);</script>";
        }
    } else {
        $error = "No students selected for attendance!";
    }
}

/* ===============================
   CANCEL TODAY'S ATTENDANCE
================================ */
if(isset($_GET["cancel_attendance"])){
    $date = date("Y-m-d");
    $delete_sql = "DELETE FROM attendance WHERE class_id='$class_id' AND date='$date'";
    if(mysqli_query($conn, $delete_sql)){
        $success = "Today's attendance has been cancelled. You can record it again!";
        // Refresh immediately to show select instead of badge
        echo "<script>window.location.href='view_class.php?id=$class_id';</script>";
        exit;
    } else {
        $error = "An error occurred while cancelling attendance!";
    }
}

/* ===== GET TODAY'S ATTENDANCE STATUS ===== */
$today = date("Y-m-d");
$attendance_status = [];
$att_sql = "SELECT student_id, status FROM attendance WHERE class_id='$class_id' AND date='$today'";
$att_result = mysqli_query($conn, $att_sql);
while($att_row = mysqli_fetch_assoc($att_result)){
    $attendance_status[$att_row['student_id']] = $att_row['status'];
}

$has_attendance_today = count($attendance_status) > 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<title>Class Details - <?= htmlspecialchars($class_info['class_name']) ?></title>
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        background: linear-gradient(135deg, #fff7f0 0%, #ffe8d9 100%);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        min-height: 100vh;
        padding: 20px;
    }

    /* Main Container */
    .main-container {
        max-width: 1400px;
        margin: 0 auto;
    }

    /* Header */
    .class-header {
        background: linear-gradient(135deg, #ff7a18, #ff944d);
        border-radius: 20px;
        padding: 30px;
        margin-bottom: 30px;
        color: white;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(255,122,24,0.3);
    }

    .class-header::before {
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

    .class-info {
        position: relative;
        z-index: 1;
    }

    .class-name {
        font-size: 32px;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .class-meta {
        display: flex;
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

    /* Alert messages */
    .alert {
        padding: 15px 20px;
        border-radius: 12px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 12px;
        animation: slideDown 0.3s ease-out;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
        border-left: 4px solid #28a745;
    }

    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border-left: 4px solid #dc3545;
    }

    .alert-info {
        background: #d1ecf1;
        color: #0c5460;
        border-left: 4px solid #17a2b8;
    }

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
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }

    .card-title {
        font-size: 20px;
        font-weight: 600;
        color: #333;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .card-title .icon {
        font-size: 24px;
    }

    /* Button group */
    .button-group {
        display: flex;
        gap: 10px;
    }

    /* Add Student Form */
    .add-student-form {
        padding: 25px;
        background: #fafafa;
        border-bottom: 1px solid #f0f0f0;
    }

    .form-group {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
        align-items: flex-end;
    }

    .form-field {
        flex: 1;
        min-width: 200px;
    }

    .form-field label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: #555;
        font-size: 13px;
    }

    .form-field input {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #ddd;
        border-radius: 10px;
        font-size: 14px;
        transition: all 0.3s;
    }

    .form-field input:focus {
        outline: none;
        border-color: #ff7a18;
        box-shadow: 0 0 0 3px rgba(255,122,24,0.1);
    }

    .btn-primary {
        background: #ff7a18;
        color: white;
        border: none;
        padding: 12px 25px;
        border-radius: 10px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-primary:hover {
        background: #ff944d;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(255,122,24,0.3);
    }

    .btn-danger {
        background: #dc3545;
        color: white;
        border: none;
        padding: 12px 25px;
        border-radius: 10px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
    }

    .btn-danger:hover {
        background: #c82333;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(220,53,69,0.3);
    }

    /* Student Table */
    .table-wrapper {
        overflow-x: auto;
    }

    .student-table {
        width: 100%;
        border-collapse: collapse;
    }

    .student-table th {
        background: #ff7a18;
        color: white;
        padding: 15px;
        text-align: left;
        font-weight: 600;
        font-size: 14px;
    }

    .student-table td {
        padding: 15px;
        border-bottom: 1px solid #f0f0f0;
        color: #333;
    }

    .student-table tbody tr:hover {
        background: #fff7f0;
        transition: background 0.3s;
    }

    /* Status badges */
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 500;
    }

    .status-present {
        background: #d4edda;
        color: #28a745;
    }

    .status-absent {
        background: #f8d7da;
        color: #dc3545;
    }

    /* Select dropdown */
    .attendance-select {
        padding: 8px 12px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.3s;
    }

    .attendance-select:focus {
        outline: none;
        border-color: #ff7a18;
    }

    /* Action buttons */
    .delete-student-btn {
        color: #dc3545;
        text-decoration: none;
        padding: 5px 10px;
        border-radius: 6px;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 13px;
    }

    .delete-student-btn:hover {
        background: #dc3545;
        color: white;
    }

    /* Save section */
    .save-section {
        padding: 20px 25px;
        background: #fafafa;
        border-top: 1px solid #f0f0f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }

    /* Empty state */
    .empty-state {
        text-align: center;
        padding: 60px;
        color: #999;
    }

    .empty-state .icon {
        font-size: 64px;
        margin-bottom: 20px;
    }

    .empty-state h3 {
        color: #ff7a18;
        margin-bottom: 10px;
    }

    /* Bottom back link */
    .bottom-back-link {
        text-align: center;
        margin-top: 20px;
    }
    
    .bottom-back-link a {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: white;
        color: #ff7a18;
        text-decoration: none;
        padding: 12px 24px;
        border-radius: 12px;
        font-weight: 600;
        transition: all 0.3s;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .bottom-back-link a:hover {
        background: #ff7a18;
        color: white;
        transform: translateX(-5px);
        box-shadow: 0 5px 20px rgba(255,122,24,0.3);
    }

    /* Responsive */
    @media (max-width: 768px) {
        body {
            padding: 15px;
        }

        .class-name {
            font-size: 24px;
        }

        .card-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .form-group {
            flex-direction: column;
        }

        .form-field {
            width: 100%;
        }

        .btn-primary, .btn-danger {
            width: 100%;
            justify-content: center;
        }

        .student-table th, 
        .student-table td {
            padding: 10px;
            font-size: 13px;
        }
        
        .save-section {
            flex-direction: column;
        }
        
        .save-section .button-group {
            width: 100%;
            flex-direction: column;
        }
        
        .save-section .button-group button,
        .save-section .button-group a {
            width: 100%;
        }
    }

    /* Animation */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .card {
        animation: fadeInUp 0.5s ease-out;
    }
</style>
</head>

<body>

<div class="main-container">
    <!-- Header -->
    <div class="class-header">
        <div class="class-info">
            <div class="class-name">📚 <?= htmlspecialchars($class_info['class_name']) ?></div>
            <div class="class-meta">
                <div class="meta-item">🆔 ID: <?= $class_id ?></div>
                <div class="meta-item">👨‍🎓 Class Size: <?= mysqli_num_rows($result) ?> students</div>
                <div class="meta-item">📅 Date: <?= date("d/m/Y") ?></div>
            </div>
        </div>
    </div>

    <!-- Messages -->
    <?php if(isset($success)): ?>
    <div class="alert alert-success">
        <span>✅</span>
        <span><?= $success ?></span>
    </div>
    <?php endif; ?>

    <?php if(isset($error)): ?>
    <div class="alert alert-error">
        <span>❌</span>
        <span><?= $error ?></span>
    </div>
    <?php endif; ?>

    <?php if(isset($info)): ?>
    <div class="alert alert-info">
        <span>ℹ️</span>
        <span><?= $info ?></span>
    </div>
    <?php endif; ?>

    <!-- Add Student Form (Admin & Academic Office) -->
    <?php if($isAdmin || $isGiaoVu): ?>
    <div class="card">
        <div class="card-header">
            <div class="card-title">
                <span class="icon">➕</span>
                <span>Add student to class</span>
            </div>
        </div>
        <div class="add-student-form">
            <form method="POST">
                <div class="form-group">
                    <div class="form-field">
                        <label>Student ID</label>
                        <input type="number" name="student_id" placeholder="Enter Student ID" required>
                    </div>
                    <button type="submit" name="add_student" class="btn-primary">
                        ➕ Add student
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Student List & Attendance -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">
                <span class="icon">👨‍🎓</span>
                <span>Student List</span>
            </div>
            <div>
                <?php if($isAdmin || $isGiaoVu || $isTeacher): ?>
                    <?php if($has_attendance_today): ?>
                        <span style="font-size: 13px; color: #28a745;">✅ Attendance recorded today: <?= count($attendance_status) ?>/<?= mysqli_num_rows($result) ?> students</span>
                    <?php else: ?>
                        <span style="font-size: 13px; color: #ff7a18;">⏰ No attendance recorded today</span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if(mysqli_num_rows($result) > 0): ?>
        <form method="POST">
            <div class="table-wrapper">
                <table class="student-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Student ID</th>
                            <th>Full Name</th>
                            <?php if($isAdmin || $isGiaoVu || $isTeacher): ?>
                            <th>Attendance</th>
                            <?php endif; ?>
                            <?php if($isAdmin || $isGiaoVu): ?>
                            <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $stt = 1;
                        while($row = mysqli_fetch_assoc($result)): 
                            $current_status = $attendance_status[$row['student_id']] ?? '';
                        ?>
                        <tr>
                            <td><?= $stt++ ?></td>
                            <td><strong><?= $row['student_id'] ?></strong></td>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            
                            <?php if($isAdmin || $isGiaoVu || $isTeacher): ?>
                            <td>
                                <?php if($has_attendance_today): ?>
                                    <span class="status-badge <?= $current_status == 'present' ? 'status-present' : 'status-absent' ?>">
                                        <?= $current_status == 'present' ? '✅ Present' : '❌ Absent' ?>
                                    </span>
                                <?php else: ?>
                                    <select name="attendance[<?= $row['student_id'] ?>]" class="attendance-select">
                                        <option value="present">✅ Present</option>
                                        <option value="absent">❌ Absent</option>
                                    </select>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                            
                            <?php if($isAdmin || $isGiaoVu): ?>
                            <td>
                                <a href="?id=<?= $class_id ?>&remove_student=<?= $row['student_id'] ?>" 
                                   class="delete-student-btn"
                                   onclick="return confirm('Are you sure you want to remove student <?= htmlspecialchars($row['full_name']) ?> from the class?')">
                                    🗑️ Remove
                                </a>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if($isAdmin || $isGiaoVu || $isTeacher): ?>
            <div class="save-section">
                <?php if($has_attendance_today): ?>
                    <div class="button-group">
                        <a href="?id=<?= $class_id ?>&cancel_attendance=1" 
                           class="btn-danger"
                           onclick="return confirm('Are you sure you want to cancel today\'s attendance? Attendance data will be deleted and you can record it again!')">
                            🔄 Cancel attendance
                        </a>
                    </div>
                    <div class="button-group">
                        <button type="submit" name="save_attendance" class="btn-primary">
                            💾 Update attendance
                        </button>
                    </div>
                <?php else: ?>
                    <div></div>
                    <div class="button-group">
                        <button type="submit" name="save_attendance" class="btn-primary">
                            💾 Save attendance
                        </button>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </form>
        <?php else: ?>
        <div class="empty-state">
            <div class="icon">👨‍🎓</div>
            <h3>No students enrolled</h3>
            <p>This class currently has no students</p>
            <?php if($isAdmin || $isGiaoVu): ?>
            <p style="margin-top: 10px;">⬆️ Add students to the class using the form above</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Bottom Back Link -->
    <div class="bottom-back-link">
        <a href="manage_classes.php">
            ⬅ Back to class management
        </a>
    </div>
</div>

</body>
</html>