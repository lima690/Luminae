<?php include("config/db.php"); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - LUMINAE</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-body">
    <div class="cloud cloud1"></div>
    <div class="cloud cloud2"></div>

    <div class="login-container">
        <div class="login-box">
            <h2>Join Luminae ✨</h2>
            <div class="welcome-text">Begin Your Journey</div>

            <form method="POST" class="login-form">
                <input type="text" name="name" placeholder="👤 Your Name" required>
                <input type="email" name="email" placeholder="📧 Email" required>
                <input type="password" name="password" placeholder="🔐 Password" required>
                <input type="password" name="confirm_password" placeholder="🔐 Confirm Password" required>
                <button type="submit" name="register">Awaken the Light 💫</button>
            </form>

            <div class="create-account" style="margin-top:1rem;">
                Already have an account? <a href="login.php">Login here 🌟</a>
            </div>

            <?php
            if (isset($_POST['register'])) {
                $name         = trim($_POST['name'] ?? '');
                $email        = trim($_POST['email'] ?? '');
                $pass         = $_POST['password'] ?? '';
                $confirm_pass = $_POST['confirm_password'] ?? '';

                if (!$name) {
                    echo "<div class='message error'>❌ Please enter your name</div>";
                } elseif ($pass !== $confirm_pass) {
                    echo "<div class='message error'>❌ Passwords do not match</div>";
                } elseif (strlen($pass) < 6) {
                    echo "<div class='message error'>❌ Password must be at least 6 characters</div>";
                } else {
                    $hashed_pass = password_hash($pass, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
                    $stmt->bind_param("s", $email);
                    $stmt->execute();
                    if ($stmt->get_result()->num_rows > 0) {
                        echo "<div class='message error'>❌ Email already registered</div>";
                    } else {
                        $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
                        $stmt->bind_param("sss", $name, $email, $hashed_pass);
                        $stmt->execute();
                        echo "<div class='message success'>✅ Registration successful! Redirecting...</div>";
                        header("refresh:2;url=login.php");
                        exit();
                    }
                }
            }
            ?>
        </div>
    </div>
</body>
</html>
