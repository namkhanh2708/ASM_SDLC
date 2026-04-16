<?php
include "db.php";

if($_SERVER["REQUEST_METHOD"]=="POST"){

$name = $_POST["class_name"];
$teacher = $_POST["teacher_id"];

$sql = "INSERT INTO class(class_name,teacher_id)
VALUES('$name','$teacher')";

mysqli_query($conn,$sql);

echo "Class added successfully";

}
?>

<h2>Add Class</h2>

<form method="POST">

Class Name
<input type="text" name="class_name">

<br><br>

Teacher ID
<input type="number" name="teacher_id">

<br><br>

<button type="submit">Add</button>

</form>