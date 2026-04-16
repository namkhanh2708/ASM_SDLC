<?php
include "db.php";
session_start();

// Check admin permission
if(!isset($_SESSION["roles"]) || !in_array("admin", $_SESSION["roles"])){
    echo "<script>alert('You do not have access permission!'); window.location='index.php';</script>";
    exit;
}

// Handle role assignment
$message = "";
$message_type = "";

if(isset($_POST["assign"])){
    $user_id = $_POST["user_id"];
    $role_id = $_POST["role"];
    
    if(!empty($user_id) && !empty($role_id)){
        $delete_sql = "DELETE FROM user_role WHERE id = $user_id";
        if($conn->query($delete_sql)){
            $insert_sql = "INSERT INTO user_role(id, role_id) VALUES($user_id, $role_id)";
            if($conn->query($insert_sql)){
                $message = "Role updated successfully!";
                $message_type = "success";
            } else {
                $message = "Error: " . $conn->error;
                $message_type = "error";
            }
        } else {
            $message = "Error: " . $conn->error;
            $message_type = "error";
        }
    } else {
        $message = "Please select a user and a role!";
        $message_type = "error";
    }
}

$search = "";
if(isset($_GET["search"])){
    $search = mysqli_real_escape_string($conn, $_GET["search"]);
}

$sql = "SELECT * FROM users 
        WHERE username LIKE '%$search%' 
        ORDER BY username ASC";
$users_result = $conn->query($sql);

$users = [];
if($users_result !== false){
    while($row = $users_result->fetch_assoc()){
        $users[] = $row;
    }
}

$roles_sql = "SELECT * FROM roles ORDER BY role_id";
$roles_result = $conn->query($roles_sql);

$roles = [];
if($roles_result !== false){
    while($row = $roles_result->fetch_assoc()){
        $roles[] = $row;
    }
}

$current_role = "";
$selected_user = null;

if(isset($_GET["user_id"]) && !empty($_GET["user_id"])){
    $user_id = intval($_GET["user_id"]);
    
    $user_query = $conn->query("SELECT * FROM users WHERE id = $user_id");
    if($user_query && $user_query->num_rows > 0){
        $selected_user = $user_query->fetch_assoc();
    }
  
    $role_query = $conn->query("SELECT role_id FROM user_role WHERE id = $user_id");
    if($role_query && $role_query->num_rows > 0){
        $role_data = $role_query->fetch_assoc();
        $current_role = $role_data["role_id"];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Role Management</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #fff7f0;
            font-family: 'Segoe UI', Arial, sans-serif;
            padding: 20px;
            min-height: 100vh;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            color: #ff7a18;
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .header p {
            color: #888;
            font-size: 14px;
        }
        
        .main-container {
            display: flex;
            gap: 30px;
            max-width: 1400px;
            margin: 0 auto;
            height: calc(100vh - 120px);
        }
        
        .left-half {
            flex: 1;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        
        .left-header {
            background: #ff7a18;
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        .left-header h2 {
            font-size: 22px;
            margin-bottom: 5px;
        }
        
        .left-header p {
            font-size: 13px;
            opacity: 0.9;
        }
        
        .user-count {
            background: rgba(255,255,255,0.2);
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            margin-top: 8px;
            font-size: 12px;
        }
        
        .search-area {
            padding: 15px;
            background: #fafafa;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .search-form {
            display: flex;
            gap: 10px;
        }
        
        .search-input {
            flex: 1;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #ff7a18;
            box-shadow: 0 0 0 3px rgba(255,122,24,0.1);
        }
        
        .search-btn {
            padding: 10px 20px;
            background: #ff7a18;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
        }
        
        .search-btn:hover {
            background: #ff944d;
        }
        
        .user-list {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
        }
        
        .user-list::-webkit-scrollbar {
            width: 8px;
        }
        
        .user-list::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .user-list::-webkit-scrollbar-thumb {
            background: #ff7a18;
            border-radius: 10px;
        }
        
        .user-list::-webkit-scrollbar-thumb:hover {
            background: #ff944d;
        }
        
        .user-card {
            background: white;
            border: 1px solid #f0f0f0;
            border-radius: 10px;
            padding: 12px 15px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        
        .user-card:hover {
            transform: translateX(5px);
            border-color: #ff7a18;
            box-shadow: 0 2px 8px rgba(255,122,24,0.1);
        }
        
        .user-card.active {
            background: #fff7f0;
            border-color: #ff7a18;
            border-left: 4px solid #ff7a18;
        }
        
        .user-name {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .user-email {
            font-size: 12px;
            color: #999;
        }
        
        .user-role-badge {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: #fff1e6;
            color: #ff7a18;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .user-card.active .user-role-badge {
            background: #ff7a18;
            color: white;
        }
        
        .right-half {
            flex: 1;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        
        .right-header {
            background: #ff7a18;
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        .right-header h2 {
            font-size: 22px;
            margin-bottom: 5px;
        }
        
        .right-header p {
            font-size: 13px;
            opacity: 0.9;
        }
        
        .role-content {
            flex: 1;
            padding: 25px;
            overflow-y: auto;
        }
        
        .user-info-card {
            background: #fff7f0;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 25px;
            text-align: center;
            border: 1px solid #ffe0cc;
        }
        
        .user-info-card h3 {
            color: #ff7a18;
            margin-bottom: 12px;
            font-size: 18px;
        }
        
        .user-detail {
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
        }
        
        .detail-item {
            text-align: center;
        }
        
        .detail-label {
            font-size: 11px;
            color: #999;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-size: 16px;
            font-weight: 600;
            color: #ff7a18;
        }
        
        .current-role {
            margin-top: 12px;
            padding: 6px 12px;
            background: white;
            border-radius: 20px;
            display: inline-block;
            font-size: 13px;
            color: #ff7a18;
        }
        
        .role-list {
            margin-top: 20px;
        }
        
        .role-option {
            background: #fafafa;
            border: 1px solid #f0f0f0;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 12px;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .role-option:hover {
            border-color: #ff7a18;
            background: #fff7f0;
        }
        
        .role-option.selected {
            border-color: #ff7a18;
            background: #fff7f0;
        }
        
        .role-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .role-name {
            font-size: 16px;
            font-weight: 600;
            color: #333;
        }
        
        .role-radio {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #ff7a18;
        }
        
        .update-btn {
            width: 100%;
            padding: 12px;
            background: #ff7a18;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
            transition: background 0.3s;
        }
        
        .update-btn:hover:not(:disabled) {
            background: #ff944d;
        }
        
        .update-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .no-user-selected {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        
        .no-user-selected .icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .no-user-selected h3 {
            color: #ff7a18;
            margin-bottom: 10px;
        }
        
        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 8px;
            text-align: center;
            font-weight: 500;
            font-size: 14px;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .back-link {
            text-align: center;
            margin-top: 30px;
        }
        
        .back-link a {
            color: #ff7a18;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .back-link a:hover {
            background: #fff1e6;
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .main-container {
                flex-direction: column;
                height: auto;
            }
            .left-half, .right-half {
                min-height: 400px;
            }
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>User Role Management</h1>
        <p>Assign permissions to user accounts</p>
    </div>
    
    <div class="main-container">
        <div class="left-half">
            <div class="left-header">
                <h2>User List</h2>
                <p>Select a user to assign roles</p>
                <div class="user-count">
                    Total: <?= count($users) ?> users
                </div>
            </div>
            
            <div class="search-area">
                <form method="GET" class="search-form">
                    <input type="text" 
                           name="search" 
                           class="search-input"
                           placeholder="Search by username..." 
                           value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="search-btn">Search</button>
                </form>
            </div>
            
            <div class="user-list">
                <?php if(count($users) > 0): ?>
                    <?php foreach($users as $u): 
                        $user_role = "No role";
                        $role_query = $conn->query("SELECT r.role_name FROM roles r JOIN user_role ur ON r.role_id = ur.role_id WHERE ur.id = {$u['id']}");
                        if($role_query && $role_query->num_rows > 0){
                            $role_data = $role_query->fetch_assoc();
                            $user_role = $role_data["role_name"];
                        }
                    ?>
                        <div class="user-card <?= (isset($_GET["user_id"]) && $_GET["user_id"] == $u["id"]) ? 'active' : '' ?>"
                             onclick="window.location.href='?search=<?= urlencode($search) ?>&user_id=<?= $u["id"] ?>'">
                            <div class="user-name"><?= htmlspecialchars($u["username"]) ?></div>
                            <div class="user-email"><?= htmlspecialchars($u["email"]) ?></div>
                            <div class="user-role-badge"><?= $user_role ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: #999;">
                        <p>No users found</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="right-half">
            <div class="right-header">
                <h2>Assign Role</h2>
                <p>Grant permissions to the account</p>
            </div>
            
            <div class="role-content">
                <?php if($message != ""): ?>
                    <div class="message <?= $message_type ?>">
                        <?= $message ?>
                    </div>
                <?php endif; ?>
                
                <?php if(isset($_GET["user_id"]) && $selected_user): ?>
                    <div class="user-info-card">
                        <h3>Account Information</h3>
                        <div class="user-detail">
                            <div class="detail-item">
                                <div class="detail-label">Username</div>
                                <div class="detail-value"><?= htmlspecialchars($selected_user["username"]) ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label">Email</div>
                                <div class="detail-value"><?= htmlspecialchars($selected_user["email"]) ?></div>
                            </div>
                        </div>
                        <?php if($current_role): ?>
                            <?php 
                                $role_name = "";
                                foreach($roles as $r){
                                    if($r["role_id"] == $current_role){
                                        $role_name = $r["role_name"];
                                        break;
                                    }
                                }
                            ?>
                            <div class="current-role">
                                Current Role: <strong><?= $role_name ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="user_id" value="<?= $_GET["user_id"] ?>">
                        
                        <div class="role-list">
                            <?php foreach($roles as $r): 
                                $role_id = $r["role_id"];
                                $role_name = $r["role_name"];
                                $is_checked = ($current_role == $role_id);
                            ?>
                                <div class="role-option <?= $is_checked ? 'selected' : '' ?>" 
                                     onclick="this.querySelector('input[type=radio]').checked=true; this.classList.add('selected');">
                                    <div class="role-header">
                                        <span class="role-name"><?= htmlspecialchars($role_name) ?></span>
                                        <input type="radio" 
                                               name="role" 
                                               value="<?= $role_id ?>"
                                               class="role-radio"
                                               <?= $is_checked ? 'checked' : '' ?>
                                               required
                                               onclick="event.stopPropagation()">
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <button type="submit" name="assign" class="update-btn">
                            Update Role
                        </button>
                    </form>
                    
                <?php else: ?>
                    <div class="no-user-selected">
                        <h3>No user selected</h3>
                        <p>Please select a user from the list on the left</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="back-link">
        <a href="index.php">← Back to Dashboard</a>
    </div>
</body>
</html>