<?php
include "db.php";

$id = $_GET["id"];

$sql = "SELECT * FROM class WHERE id='$id'";
$result = mysqli_query($conn,$sql);
$class = mysqli_fetch_assoc($result);

if($_SERVER["REQUEST_METHOD"]=="POST"){

$name = $_POST["class_name"];

$sql = "UPDATE class
SET class_name='$name'
WHERE id='$id'";

mysqli_query($conn,$sql);

echo "Updated successfully";

}
?>

<form method="POST">

Class name
<input type="text"
name="class_name"
value="<?= $class["class_name"] ?>">

<button type="submit">Save</button>

</form>