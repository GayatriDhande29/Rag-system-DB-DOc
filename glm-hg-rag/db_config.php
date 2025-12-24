<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = $_POST['host'] ?? 'localhost';
    $username = $_POST['username'] ?? 'root';
    $password = $_POST['password'] ?? '';
    
    // Test connection
    require_once 'Database.php';
    $result = Database::testConnection($host, $username, $password);
    
    if ($result['success']) {
        // Save to session
        $_SESSION['db_config'] = [
            'host' => $host,
            'username' => $username,
            'password' => $password
        ];
        
        // Redirect to setup
        header("Location: setup_database.php");
        exit();
    } else {
        $error = $result['message'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Configuration - RAG System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 500px;
            margin: 0 auto;
            padding: 20px;
            line-height: 1.6;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        button {
            background-color: #4a6fa5;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
        }
        button:hover {
            background-color: #3a5a8c;
        }
        .error {
            color: #e74c3c;
            margin-top: 10px;
            padding: 10px;
            background-color: #f8d7da;
            border-radius: 4px;
        }
        .info-box {
            background-color: #e8f4f8;
            border-left: 4px solid #4a6fa5;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <h1>Database Configuration</h1>
    
    <div class="info-box">
        <p>Please enter your MySQL connection details. For XAMPP, the default username is usually "root" and you may need to enter your MySQL root password.</p>
    </div>
    
    <?php if (isset($error)): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <form method="post">
        <div class="form-group">
            <label for="host">Host:</label>
            <input type="text" name="host" id="host" value="localhost" required>
        </div>
        
        <div class="form-group">
            <label for="username">Username:</label>
            <input type="text" name="username" id="username" value="root" required>
        </div>
        
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" name="password" id="password">
            <small>Leave empty if no password is set</small>
        </div>
        
        <button type="submit">Test Connection</button>
    </form>
</body>
</html>