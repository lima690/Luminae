<?php include("includes/auth.php"); include("config/db.php");
$uid = $_SESSION['user_id'];
$message = '';
$error = '';

$stmt = $conn->prepare("SELECT name,email,profile_pic FROM users WHERE id=?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $profile_pic_path = $user['profile_pic'];

    // Handle profile picture upload
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/profile/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $file_name = uniqid() . '_' . basename($_FILES['profile_pic']['name']);
        $target_file = $upload_dir . $file_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($imageFileType, $allowed_types) && $_FILES['profile_pic']['size'] < 5000000) { // 5MB limit
            if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target_file)) {
                $profile_pic_path = $target_file;
            } else {
                $error = 'Failed to upload profile picture.';
            }
        } else {
            $error = 'Invalid file type or file too large.';
        }
    }

    if (!$name || !$email) {
        $error = 'Please fill in your name and email.';
    } elseif ($password && $password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE email=? AND id<>?");
        $checkStmt->bind_param("si", $email, $uid);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        if ($checkResult->num_rows > 0) {
            $error = 'This email is already in use.';
        } else {
            if ($password) {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $updateStmt = $conn->prepare("UPDATE users SET name=?, email=?, password=?, profile_pic=? WHERE id=?");
                $updateStmt->bind_param("sssssi", $name, $email, $hashed, $profile_pic_path, $uid);
            } else {
                $updateStmt = $conn->prepare("UPDATE users SET name=?, email=?, profile_pic=? WHERE id=?");
                $updateStmt->bind_param("sssi", $name, $email, $profile_pic_path, $uid);
            }
            $updateStmt->execute();
            $message = 'Your profile was updated successfully.';
            $_SESSION['user_name'] = $name;
            $user['name'] = $name;
            $user['email'] = $email;
            $user['profile_pic'] = $profile_pic_path;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - LUMINAE</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header>
        <div class="nav-container">
            <div class="logo-wrap">
                <a href="dashboard.php" class="logo">LUMINAE</a>
                <span class="logo-tagline">where little moments glow ✨</span>
            </div>
            <nav class="nav-links">
                <a href="logout.php" class="logout-btn">Logout 👋</a>
            </nav>
        </div>
    </header>

    <main class="dashboard-layout">
        <aside class="sidebar">
            <div class="sidebar-profile">
                <?php if ($user['profile_pic']): ?>
                    <img src="<?php echo htmlspecialchars($user['profile_pic']); ?>" alt="Profile" class="avatar-circle">
                <?php else: ?>
                    <div class="avatar-circle"><?php echo strtoupper(substr(htmlspecialchars($user['name'] ?? 'U'), 0, 1)); ?></div>
                <?php endif; ?>
                <div class="sidebar-profile-info">
                    <p class="profile-name"><?php echo htmlspecialchars($user['name'] ?? 'Friend'); ?></p>
                    <span class="profile-note">Settings</span>
                </div>
            </div>

            <ul class="nav-menu">
                <li><a href="dashboard.php">Home</a></li>
                <li><a href="moments.php">Moments</a></li>
                <li><a href="special.php">Special People</a></li>
                <li><a href="mood.php">Mood Calendar</a></li>
                <li><a href="memory_capsule.php">My Gallery 🖼️</a></li>
                <li><a href="budget.php">Budget 💰</a></li>
                <li><a href="settings.php" class="active">Settings</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </aside>

        <section class="dashboard-main">
            <section class="hero-card">
                <div class="hero-header">
                    <div>
                        <p class="eyebrow">Settings</p>
                        <h1>Update your profile</h1>
                        <p class="hero-copy">Change your name, email, and password here. Your profile is visible on the home page.</p>
                    </div>
                </div>
            </section>

            <section class="section-card">
                <div class="section-header">
                    <div>
                        <p class="eyebrow">Edit Details</p>
                        <h2>Profile settings</h2>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="message error"><?php echo htmlspecialchars($error); ?></div>
                <?php elseif ($message): ?>
                    <div class="message success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" class="form-stack">
                    <label>Profile Picture</label>
                    <input type="file" name="profile_pic" accept="image/*">
                    <?php if ($user['profile_pic']): ?>
                        <p>Current: <img src="<?php echo htmlspecialchars($user['profile_pic']); ?>" alt="Profile" style="width: 50px; height: 50px; border-radius: 50%;"></p>
                    <?php endif; ?>
                    <label>Name</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    <label>New Password</label>
                    <input type="password" name="password" placeholder="Leave blank to keep current password">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" placeholder="Repeat new password">
                    <button type="submit" class="primary-btn">Save Settings</button>
                </form>
            </section>
        </section>
    </main>

    <footer>
        <p>✨ Your Luminae settings are saved with care ✨</p>
    </footer>
</body>
</html>
