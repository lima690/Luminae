<?php include("includes/auth.php"); include("config/db.php"); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - LUMINAE</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include("includes/auth.php"); include("config/db.php"); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - LUMINAE</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <!-- HEADER -->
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
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        // Get mood statistics
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM moments WHERE user_id=?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        $count_result = $stmt->get_result();
        $count = $count_result->fetch_assoc();
        
        $moods = [];
        $mood_options = ['😊 Happy', '😢 Sad', '😌 Calm', '😡 Angry', '🏆 Proud'];
        foreach($mood_options as $mood_opt) {
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM moments WHERE user_id=? AND mood=?");
            $stmt->bind_param("is", $uid, $mood_opt);
            $stmt->execute();
            $result = $stmt->get_result();
            $data = $result->fetch_assoc();
            $moods[$mood_opt] = $data['count'];
        }
        ?>

        <div class="box profile-card">
            <div class="profile-header">
                <div class="avatar-circle"><?php echo strtoupper(substr(htmlspecialchars($user['name']), 0, 1)); ?></div>
                <div class="profile-details">
                    <h2>👤 <?php echo htmlspecialchars($user['name']); ?></h2>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                    <p><strong>Total Moments:</strong> <?php echo $count['total']; ?></p>
                </div>
            </div>
        </div>

        <div class="box stats-grid">
            <div class="stats-card">
                <h3>📈 Your Statistics</h3>
                <div class="stats-container">
                    <div class="stat-card">
                        <div class="stat-emoji">😊</div>
                        <div class="stat-label">Happy</div>
                        <div class="stat-number"><?php echo $moods['😊 Happy']; ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-emoji">😢</div>
                        <div class="stat-label">Sad</div>
                        <div class="stat-number"><?php echo $moods['😢 Sad']; ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-emoji">😌</div>
                        <div class="stat-label">Calm</div>
                        <div class="stat-number"><?php echo $moods['😌 Calm']; ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-emoji">😡</div>
                        <div class="stat-label">Angry</div>
                        <div class="stat-number"><?php echo $moods['😡 Angry']; ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-emoji">🏆</div>
                        <div class="stat-label">Proud</div>
                        <div class="stat-number"><?php echo $moods['🏆 Proud']; ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="box" style="text-align: center; background: linear-gradient(135deg, #fdf6e8 0%, #f5e6c0 100%); border: 2px solid #f5e6c0;">
            <h3>💖 Your Luminae Journey</h3>
            <p>You've shared <?php echo $count['total']; ?> precious moments with us!</p>
            <p style="color: #c4922a; font-weight: bold;">Keep shining ✨</p>
        </div>
    </div>

    <footer>
        <p>✨ Every moment you share makes the world brighter ✨</p>
    </footer>
</body>
</html>
