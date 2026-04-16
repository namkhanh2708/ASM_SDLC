<?php
include "db.php";

$class_id = $_GET["class_id"];

if($_SERVER["REQUEST_METHOD"]=="POST"){

$student_id = $_POST["student_id"];

$sql = "INSERT INTO class_students(class_id,student_id)
VALUES('$class_id','$student_id')";

mysqli_query($conn,$sql);

echo "Student added successfully";

}
?>

<form method="POST">

Student ID
<input type="number" name="student_id">

<button type="submit">Add</button>

</form>