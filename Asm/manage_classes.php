<?php
session_start();
include "db.php";

/* ===== ADD CLASS ===== */

if(isset($_POST["add_class"])){

$class_name = $_POST["class_name"];

$sql = "INSERT INTO classes(class_name)
VALUES('$class_name')";

mysqli_query($conn,$sql);

header("Location: manage_classes.php");
exit;
}

/* ===== DELETE CLASS ===== */

if(isset($_GET["delete"])){

$class_id = $_GET["delete"];

$sql = "DELETE FROM classes WHERE class_id='$class_id'";

mysqli_query($conn,$sql);

header("Location: manage_classes.php");
exit;
}

/* ===== GET CLASS LIST ===== */

$sql = "SELECT * FROM classes";
$result = mysqli_query($conn,$sql);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Manage Classes</title>
<link rel="stylesheet" href="css/style.css">
</head>

<body>

<h2 class="title">Manage Classes</h2>

<div class="class-container">

<!-- ===== ADD CLASS FORM ===== -->

<div class="add-class-box">
<h3>Add Class</h3>

<form method="POST">

<input type="text" name="class_name" placeholder="Enter class name" required>

<button type="submit" name="add_class">Add Class</button>

</form>

</div>


<!-- ===== CLASS LIST ===== -->

<table class="class-table">

<tr>
<th>ID</th>
<th>Class Name</th>
<th class="action-col">Action</th>
</tr>

<?php while($row = mysqli_fetch_assoc($result)){ ?>

<tr>

<td><?= $row["class_id"] ?></td>

<td><?= $row["class_name"] ?></td>

<td class="action-col">

<a class="action-btn view-btn"
href="view_class.php?id=<?= $row["class_id"] ?>">
View
</a>

<a class="action-btn delete-btn"
href="manage_classes.php?delete=<?= $row["class_id"] ?>"
onclick="return confirm('Are you sure you want to delete this class?')">
Delete
</a>

</td>

</tr>

<?php } ?>

</table>

</div>

<a href="index.php" class="back-link">⬅ Back to Home</a>

</body>
</html>