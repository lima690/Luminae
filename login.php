<?php session_start(); include("config/db.php"); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - LUMINAE</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-body">
    <!-- CLOUD DECORATIONS -->
    <div class="cloud cloud1"></div>
    <div class="cloud cloud2"></div>

    <!-- LOGIN CONTAINER -->
    <div class="login-container">
        <!-- LEFT CAT -->
        <!-- <div class="login-left">
            <img src="assets/cat.png" alt="Cute Cat" title="Hello there! 😸">
        </div> -->

        <!-- LOGIN BOX (CENTER) -->
        <div class="login-box">
            <h2>Login to Luminae ✨</h2>
            <div class="welcome-text">Welcome Back</div>

            <form method="POST" class="login-form">
                <input type="email" name="email" placeholder="📧 Email / ID" required>
                <input type="password" name="password" placeholder="🔐 Password" required>
                <button type="submit" name="login">Enter Your World 💫</button>
            </form>

            <div class="login-box-footer">This is your little space</div>

            <div class="create-account">
                Don't have an account? <a href="register.php">Create one now 🌟</a>
            </div>

            <?php
            if (isset($_POST['login'])) {
                $email = $_POST['email'];
                $pass = $_POST['password'];

                $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $res = $stmt->get_result();
                $user = $res->fetch_assoc();

                if ($user && password_verify($pass, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    header("Location: loading.php");
                } else {
                    echo "<div class='message error'>❌ Wrong email or password</div>";
                }
            }
            ?>
        </div>

        <!-- RIGHT CAT -->
        <!-- <div class="login-right">
            <img src="assets/cat.png" alt="Cute Cat" title="Welcome! 😻">
        </div> -->
    </div>
</body>
</html>