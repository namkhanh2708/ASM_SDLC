<?php
include "db.php";
session_start();

if(!in_array("admin", $_SESSION["roles"])){
echo "You do not have permission!";
exit;
}

if(isset($_POST["create"])){

$username=$_POST["username"];
$email=$_POST["email"];
$password=md5($_POST["password"]);
$role=$_POST["role"];

$conn->query("INSERT INTO users(username,email,password)
VALUES('$username','$email','$password')");

$user_id=$conn->insert_id;

$conn->query("INSERT INTO user_role(id,role_id)
VALUES($user_id,$role)");

echo "Account created successfully";
}
?>