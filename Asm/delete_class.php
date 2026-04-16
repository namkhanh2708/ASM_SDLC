<?php
include "db.php";

$id = $_GET["id"];

$sql = "DELETE FROM class WHERE id='$id'";

mysqli_query($conn,$sql);

header("Location: manage_classes.php");
?>