<?php
require_once("classes/DB.php");
date_default_timezone_set('Australia/Sydney');
$success = $error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $password = trim($_POST['password']);
    $type     = $_POST['type'] ?? 'user';

    if (!$name || !$email || !$phone || !$password) {
        $error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address.";
    } else {
        $conn = DB::connect();
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (name, phone, email, password, type) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $phone, $email, $hashedPassword, $type);
        if ($stmt->execute()) {
            $success = "Registration successful! <a href='index.php'>Login now</a>";
        } else {
            $error = "Email already exists or error occurred.";
        }
        $stmt->close();
        $conn->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Register - EasyEV Charging</title>
  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background: linear-gradient(to right, #e8f0ff, #f8fbff);
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
      margin: 0;
    }

    .form-container {
      background: white;
      padding: 40px 30px;
      border-radius: 15px;
      box-shadow: 0 8px 24px rgba(0,0,0,0.08);
      width: 100%;
      max-width: 420px;
    }

    h2 {
      text-align: center;
      margin-bottom: 25px;
      color: #3b3b98;
    }

    input, select {
      width: 100%;
      padding: 12px;
      margin-bottom: 15px;
      border-radius: 8px;
      border: 1px solid #ccc;
      box-sizing: border-box;
    }

    input[type="submit"] {
      background-color: #3b3b98;
      color: white;
      font-weight: bold;
      border: none;
      cursor: pointer;
      transition: 0.3s ease;
    }

    input[type="submit"]:hover {
      background-color: #2a2a75;
    }
    
    .login-link {
        text-align: center;
        margin-top: 20px;
        font-size: 14px;
    }
    .login-link a {
        color: #3b3b98;
        text-decoration: none;
        font-weight: bold;
    }

    .message {
      text-align: center;
      margin-top: 15px;
    }

    .error { color: red; }
    .success { color: green; }
  </style>
</head>
<body>
  <div class="form-container">
    <h2>Register</h2>
    <form method="POST">
      <input type="text" name="name" placeholder="Full Name" required>
      <input type="email" name="email" placeholder="Email" required>
      <input type="text" name="phone" placeholder="Phone" required>
      <input type="password" name="password" placeholder="Password" required>
      <select name="type" required>
        <option value="user">User</option>
        <option value="admin">Admin</option>
      </select>
      <input type="submit" value="Register">
    </form>

    <?php if ($error): ?>
      <p class="message error"><?= $error ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
      <p class="message success"><?= $success ?></p>
    <?php endif; ?>
                                  
    <div class="login-link">
        Already Registered? <a href="index.php">Login here</a>
    </div>
  </div>
</body>
</html>

