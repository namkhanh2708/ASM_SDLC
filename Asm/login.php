<?php
include "db.php";
session_start();

if(isset($_POST["login"])){

    $username = $_POST["username"];
    $password = md5($_POST["password"]);

    $sql = "SELECT * FROM users WHERE username='$username'";
    $result = $conn->query($sql);

    if($result->num_rows == 1){

        $user = $result->fetch_assoc();

        if($password == $user["password"]){

            $role_sql = "SELECT r.role_name FROM roles r
                         JOIN user_role ur ON r.role_id = ur.role_id
                         WHERE ur.id = {$user["id"]}";

            $rs = $conn->query($role_sql);
            $roles = [];

            while($row = $rs->fetch_assoc()){
                $roles[] = $row["role_name"];
            }

            $_SESSION["id"] = $user["id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["roles"] = $roles;

            header("Location: index.php");
            exit;

        } else {
            $error = "Incorrect password";
        }

    } else {
        $error = "Account does not exist";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Login</title>
<link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="form-container">
    <h2>Login</h2>

    <?php if(isset($error)): ?>
        <p class='error'><?= $error ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Username</label>
        <input type="text" name="username" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit" name="login">Login</button>
    </form>

    <p class="register-link">
        Don't have an account? 
        <a href="register.php">Register now</a>
    </p>
</div>

</body>
</html>