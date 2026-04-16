<?php
session_start();
include "db.php";

/* CHECK LOGIN */
if(!isset($_SESSION["id"])){
    header("Location: login.php");
    exit;
}

/* ADMIN ONLY */
if(!in_array("admin", $_SESSION["roles"])){
    echo "<script>alert('You do not have access permission!'); window.location='index.php';</script>";
    exit;
}

/* DELETE USER */
if(isset($_GET["delete"])){
    $id = $_GET["delete"];
    
    $conn->query("DELETE FROM user_role WHERE id = '$id'");
    $conn->query("DELETE FROM users WHERE id = '$id'");
    
    header("Location: manage_users.php");
    exit;
}

/* SEARCH */
$search = "";
if(isset($_GET["search"])){
    $search = mysqli_real_escape_string($conn, $_GET["search"]);
}

$sql = "
SELECT users.*, GROUP_CONCAT(roles.role_name SEPARATOR ', ') as roles
FROM users
LEFT JOIN user_role ON users.id = user_role.id
LEFT JOIN roles ON user_role.role_id = roles.role_id
WHERE users.username LIKE '%$search%' 
   OR users.email LIKE '%$search%'
GROUP BY users.id
ORDER BY users.id DESC
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Management</title>
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        background: linear-gradient(135deg, #fff7f0 0%, #ffe8d9 100%);
        font-family: 'Segoe UI', Arial, sans-serif;
        padding: 20px;
        min-height: 100vh;
    }

    .page-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .page-header h1 {
        color: #ff7a18;
        font-size: 32px;
        margin-bottom: 10px;
    }

    .page-header p {
        color: #888;
        font-size: 14px;
    }

    .container {
        max-width: 1200px;
        margin: 0 auto;
        background: white;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        overflow: hidden;
    }

    .search-box {
        background: #fafafa;
        padding: 20px;
        border-bottom: 1px solid #f0f0f0;
        display: flex;
        gap: 10px;
    }

    .search-input {
        flex: 1;
        padding: 12px 15px;
        border: 1px solid #ddd;
        border-radius: 10px;
        font-size: 14px;
        transition: all 0.3s;
    }

    .search-input:focus {
        outline: none;
        border-color: #ff7a18;
        box-shadow: 0 0 0 3px rgba(255,122,24,0.1);
    }

    .search-btn {
        padding: 12px 25px;
        background: #ff7a18;
        color: white;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s;
    }

    .search-btn:hover {
        background: #ff944d;
        transform: translateY(-2px);
    }

    .user-table {
        width: 100%;
        border-collapse: collapse;
    }

    .user-table thead {
        background: #ff7a18;
        color: white;
    }

    .user-table th {
        padding: 15px;
        text-align: left;
        font-weight: 600;
        font-size: 14px;
    }

    .user-table td {
        padding: 15px;
        border-bottom: 1px solid #f0f0f0;
        color: #333;
    }

    .user-table tbody tr:hover {
        background: #fff7f0;
        transition: background 0.3s;
    }

    .role-badge {
        display: inline-block;
        padding: 4px 10px;
        background: #fff7f0;
        color: #ff7a18;
        border-radius: 15px;
        font-size: 12px;
        font-weight: 500;
        margin: 2px;
    }

    .no-role {
        color: #999;
        font-style: italic;
    }

    .action-buttons {
        display: flex;
        gap: 10px;
    }

    .action-btn {
        padding: 6px 15px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.3s;
        display: inline-block;
    }

    .view-btn {
        background: #e8f5e9;
        color: #4caf50;
        border: 1px solid #c8e6c9;
    }

    .view-btn:hover {
        background: #4caf50;
        color: white;
        transform: translateY(-2px);
    }

    .delete-btn {
        background: #ffebee;
        color: #f44336;
        border: 1px solid #ffcdd2;
    }

    .delete-btn:hover {
        background: #f44336;
        color: white;
        transform: translateY(-2px);
    }

    .back-link {
        display: inline-block;
        margin-top: 20px;
        color: #ff7a18;
        text-decoration: none;
        font-weight: 500;
        padding: 10px 20px;
        border-radius: 10px;
        transition: all 0.3s;
    }

    .back-link:hover {
        background: #fff7f0;
        text-decoration: underline;
    }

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

    @media (max-width: 768px) {
        .user-table {
            display: block;
            overflow-x: auto;
        }
        .action-buttons {
            flex-direction: column;
            gap: 5px;
        }
        .search-box {
            flex-direction: column;
        }
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .container {
        animation: fadeIn 0.5s ease-out;
    }
</style>
</head>

<body>

<div class="page-header">
    <h1>User Management</h1>
    <p>Manage user accounts and permissions in the system</p>
</div>

<div class="container">
    <form method="GET" class="search-box">
        <input type="text" 
               name="search" 
               class="search-input"
               placeholder="Search by username or email..." 
               value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="search-btn">Search</button>
        <?php if($search != ""): ?>
            <a href="manage_users.php" class="search-btn" style="background:#999;">Clear</a>
        <?php endif; ?>
    </form>

    <?php if($result && $result->num_rows > 0): ?>
    <table class="user-table">
        <thead>
            <tr><th>ID</th><th>Username</th><th>Email</th><th>Roles</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $row["id"] ?></td>
                <td><strong><?= htmlspecialchars($row["username"]) ?></strong></td>
                <td><?= htmlspecialchars($row["email"]) ?></td>
                <td>
                    <?php if($row["roles"]): ?>
                        <?php 
                        $roles_array = explode(', ', $row["roles"]);
                        foreach($roles_array as $role):
                        ?>
                            <span class="role-badge"><?= htmlspecialchars($role) ?></span>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span class="no-role">No role assigned</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="action-buttons">
                        <a class="action-btn view-btn" 
                           href="manage_roles.php?user_id=<?= $row["id"] ?>">
                            Assign Role
                        </a>
                        <a class="action-btn delete-btn" 
                           href="?delete=<?= $row["id"] ?>"
                           onclick="return confirm('Are you sure you want to delete user <?= htmlspecialchars($row['username']) ?>? This action cannot be undone!')">
                            🗑️ Delete
                        </a>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
        <h3>No users found</h3>
        <p>No users match the keyword "<?= htmlspecialchars($search) ?>"</p>
    </div>
    <?php endif; ?>
</div>

<div style="text-align: center; margin-top: 30px;">
    <a href="index.php" class="back-link">⬅ Back to Dashboard</a>
</div>

</body>
</html>