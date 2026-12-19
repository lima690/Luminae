<?php include("includes/auth.php"); include("config/db.php");

$uid = $_SESSION['user_id'];
$userStmt = $conn->prepare("SELECT name, email, profile_pic FROM users WHERE id=?");
$userStmt->bind_param("i", $uid);
$userStmt->execute();
$userResult = $userStmt->get_result();
$user = $userResult->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - LUMINAE</title>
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

    <?php
    $stmt = $conn->prepare("SELECT * FROM moments WHERE user_id=? ORDER BY created_at DESC");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $data = $stmt->get_result();

    $moments = [];
    $counts = [
        'total' => 0,
        'happy' => 0,
        'calm' => 0,
        'sad' => 0,
        'angry' => 0,
        'proud' => 0
    ];

    while ($row = $data->fetch_assoc()) {
        $moments[] = $row;
        $counts['total']++;
        $mood = strtolower($row['mood']);

        if (strpos($mood, 'happy') !== false) {
            $counts['happy']++;
        }
        if (strpos($mood, 'calm') !== false) {
            $counts['calm']++;
        }
        if (strpos($mood, 'sad') !== false) {
            $counts['sad']++;
        }
        if (strpos($mood, 'angry') !== false) {
            $counts['angry']++;
        }
        if (strpos($mood, 'proud') !== false) {
            $counts['proud']++;
        }
    }

    $highlightTitle = 'Keep shining today';
    $highlightText = 'Your diary is full of beautiful moments. Add a new memory to keep it glowing.';
    if ($counts['proud'] > 0) {
        $highlightTitle = 'Celebrate your proud moments';
        $highlightText = 'You have pride-worthy moments in your diary. Keep adding your wins and reflections.';
    } elseif ($counts['happy'] > 0) {
        $highlightTitle = 'Happy memories are blooming';
        $highlightText = 'Your diary holds smiles and joy. Capture another peaceful moment today.';
    } elseif ($counts['calm'] > 0) {
        $highlightTitle = 'A calm moment to remember';
        $highlightText = 'Your diary is filled with gentle emotions. Keep the calm chapter alive.';
    } elseif ($counts['sad'] > 0) {
        $highlightTitle = 'Your feelings matter';
        $highlightText = 'Writing down what you feel can help. Your diary is a safe place for every mood.';
    }
    ?>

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
                    <span class="profile-note">Home</span>
                </div>
            </div>

            <ul class="nav-menu">
                <li><a href="dashboard.php" class="active">Home</a></li>
                <li><a href="moments.php">Moments</a></li>
                <li><a href="special.php">Special People</a></li>
                <li><a href="mood.php">Mood Calendar</a></li>
                <li><a href="memory_capsule.php">My Gallery 🖼️</a></li>
                <li><a href="budget.php">Budget 💰</a></li>
                <li><a href="settings.php">Settings</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </aside>

        <section class="dashboard-main">
            <section class="hero-card">
                <div class="hero-header">
                    <div>
                        <p class="eyebrow">Welcome</p>
                        <h1>Welcome back, <?php echo htmlspecialchars($user['name'] ?? 'Friend'); ?>!</h1>
                        <p class="hero-copy">This is your Luminae home. Your profile, mood summary, and daily highlights live here.</p>
                    </div>
                    <div class="hero-badge">Today • <?php echo date('F j, Y'); ?></div>
                </div>
            </section>

            <div class="home-highlights-grid">
                <article class="summary-card highlight-card">
                    <p class="eyebrow">Today's Highlight</p>
                    <h2><?php echo $highlightTitle; ?></h2>
                    <p><?php echo $highlightText; ?></p>
                </article>
            </div>

            <div class="section-row">
                <section class="section-card profile-summary-card">
                    <div class="section-header">
                        <div>
                            <p class="eyebrow">Your Profile</p>
                            <h2>About you</h2>
                        </div>
                    </div>

                    <div class="profile-summary-content">
                        <div class="profile-summary-avatar"><?php echo strtoupper(substr(htmlspecialchars($user['name'] ?? 'U'), 0, 1)); ?></div>
                        <div>
                            <p class="profile-summary-name"><?php echo htmlspecialchars($user['name'] ?? 'Friend'); ?></p>
                            <p class="profile-summary-email"><?php echo htmlspecialchars($user['email'] ?? ''); ?></p>
                            <p class="profile-summary-text">Total Moments: <strong><?php echo $counts['total']; ?></strong></p>
                        </div>
                    </div>

                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-emoji">🥰</div>
                            <div class="stat-label">Happy</div>
                            <div class="stat-number"><?php echo $counts['happy']; ?></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-emoji">😌</div>
                            <div class="stat-label">Calm</div>
                            <div class="stat-number"><?php echo $counts['calm']; ?></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-emoji">😢</div>
                            <div class="stat-label">Sad</div>
                            <div class="stat-number"><?php echo $counts['sad']; ?></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-emoji">😡</div>
                            <div class="stat-label">Angry</div>
                            <div class="stat-number"><?php echo $counts['angry']; ?></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-emoji">🏆</div>
                            <div class="stat-label">Proud</div>
                            <div class="stat-number"><?php echo $counts['proud']; ?></div>
                        </div>
                    </div>
                </section>

                <section class="section-card recent-moments-card">
                    <div class="section-header">
                        <div>
                            <p class="eyebrow">Today’s Moments</p>
                            <h2>Recent entries</h2>
                        </div>
                        <a href="moments.php" class="action-btn">View All Moments</a>
                    </div>

                    <?php if (count($moments) > 0): ?>
                        <div class="moment-list">
                            <?php foreach (array_slice($moments, 0, 3) as $row): ?>
                                <article class="moment-item">
                                    <div class="moment-top">
                                        <span class="mood-pill"><?php echo htmlspecialchars($row['mood']); ?></span>
                                        <small><?php echo date('M d, Y', strtotime($row['created_at'] ?? 'now')); ?></small>
                                    </div>
                                    <p><?php echo nl2br(htmlspecialchars($row['note'])); ?></p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>No moments yet. Create a mood entry in the Moments page to start.</p>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </section>
    </main>

    <footer>
        <p>✨ Every moment shines brightest when shared ✨</p>
        <p style="margin-top: 1rem; font-size: 12px;">Luminae © 2024 - Your Light Within</p>
    </footer>
</body>
</html>
