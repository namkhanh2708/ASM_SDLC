<?php
include "db.php";
session_start();

if(!isset($_SESSION["id"])){
header("Location: login.php");
exit;
}

if(!in_array("admin", $_SESSION["roles"]) && !in_array("phong_giao_vu", $_SESSION["roles"])){
echo "You don't have permission!";
exit;
}

/* UPDATE STUDENT */
if(isset($_POST["update"])){

$new_id = $_POST["student_id"];
$old_id = $_POST["old_id"];
$name = $_POST["fullname"];
$email = $_POST["email"];

$check = $conn->query("SELECT * FROM students WHERE student_id='$new_id'");

if($check->num_rows > 0 && $new_id != $old_id){

$error = "Student ID already exists";

}else{

$conn->query("
UPDATE students
SET student_id='$new_id',
full_name='$name',
email='$email'
WHERE student_id='$old_id'
");

}
}

/* DELETE */
if(isset($_GET["delete"])){

$id = $_GET["delete"];

$conn->query("DELETE FROM students WHERE student_id='$id'");

header("Location: manage_students.php");
}

/* SEARCH */
$search = "";

if(isset($_GET["search"])){
$search = $_GET["search"];
}


$sql = "
SELECT students.*, classes.class_name
FROM students

LEFT JOIN class_students 
ON students.student_id = class_students.student_id

LEFT JOIN classes
ON class_students.class_id = classes.class_id

JOIN users
ON students.student_id = users.id

JOIN user_role
ON users.id = user_role.id

JOIN roles
ON user_role.role_id = roles.role_id

WHERE roles.role_name = 'student'
AND (
    students.student_id LIKE '%$search%' 
    OR students.full_name LIKE '%$search%'
)
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Manage Students</title>
<link rel="stylesheet" href="css/style.css">
</head>

<body>

<h2 class="title">Manage Students</h2>

<!-- SEARCH -->
<form method="GET" class="search-box">

<input type="text" name="search" placeholder="Search students..." value="<?= $search ?>">

<button>Search</button>

</form>

<?php
if(isset($error)){
echo "<p class='error'>$error</p>";
}
?>

<table class="student-table">

<tr>
<th>Student ID</th>
<th>Full Name</th>
<th>Email</th>
<th>Class</th>
<th>Action</th>
</tr>

<?php while($row = $result->fetch_assoc()): ?>

<tr>

<form method="POST">

<td>
<input type="text" name="student_id" value="<?= $row["student_id"] ?>">
<input type="hidden" name="old_id" value="<?= $row["student_id"] ?>">
</td>

<td>
<input type="text" name="fullname" value="<?= $row["full_name"] ?>">
</td>

<td>
<input type="text" name="email" value="<?= $row["email"] ?>">
</td>

<td>
<?= $row["class_name"] ?? "No class assigned" ?>
</td>

<td>

<button name="update">Update</button>

<a class="delete-btn"
href="?delete=<?= $row["student_id"] ?>"
onclick="return confirm('Delete student?')">
Delete
</a>

</td>

</form>

</tr>

<?php endwhile; ?>

</table>

<a href="index.php" class="back-link">⬅ Back to Home</a>

</body>
</html>