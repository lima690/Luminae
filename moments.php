<?php include("includes/auth.php"); include("config/db.php");
$uid = $_SESSION['user_id'];
$userStmt = $conn->prepare("SELECT name,email,profile_pic FROM users WHERE id=?");
$userStmt->bind_param("i", $uid);
$userStmt->execute();
$userResult = $userStmt->get_result();
$user = $userResult->fetch_assoc();

$stmt = $conn->prepare("SELECT * FROM moments WHERE user_id=? ORDER BY created_at DESC");
$stmt->bind_param("i", $uid);
$stmt->execute();
$momentsResult = $stmt->get_result();
$moments = [];
while ($row = $momentsResult->fetch_assoc()) {
    $moments[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moments - LUMINAE</title>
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
                <?php if (!empty($user['profile_pic'])): ?>
                    <img src="<?php echo htmlspecialchars($user['profile_pic']); ?>" alt="Profile" class="avatar-circle">
                <?php else: ?>
                    <div class="avatar-circle"><?php echo strtoupper(substr(htmlspecialchars($user['name'] ?? 'U'), 0, 1)); ?></div>
                <?php endif; ?>
                <div class="sidebar-profile-info">
                    <p class="profile-name"><?php echo htmlspecialchars($user['name'] ?? 'Friend'); ?></p>
                    <span class="profile-note">Moments</span>
                </div>
            </div>

            <ul class="nav-menu">
                <li><a href="dashboard.php">Home</a></li>
                <li><a href="moments.php" class="active">Moments</a></li>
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
                        <p class="eyebrow">Your Moments</p>
                        <h1>All your diary entries</h1>
                        <p class="hero-copy">Add, edit, or remove the moments that matter most inside Luminae.</p>
                    </div>
                    <div class="hero-badge"><?php echo date('F j, Y'); ?></div>
                </div>
            </section>

            <section class="section-card">
                <div class="section-header">
                    <div>
                        <p class="eyebrow">New Moment</p>
                        <h2>Create your memory</h2>
                    </div>
                </div>

                <form method="POST" action="moments/add.php" class="quick-form">
                    <select name="mood" required>
                        <option value="">Choose mood</option>
                        <option value="😊 Happy">😊 Happy</option>
                        <option value="😢 Sad">😢 Sad</option>
                        <option value="😌 Calm">😌 Calm</option>
                        <option value="😡 Angry">😡 Angry</option>
                        <option value="🏆 Proud">🏆 Proud</option>
                    </select>
                    <textarea name="note" placeholder="Write your memory..." required></textarea>
                    <button type="submit" class="primary-btn">Add Moment</button>
                </form>
            </section>

            <section class="section-card">
                <div class="section-header">
                    <div>
                        <p class="eyebrow">My Moments</p>
                        <h2>Your list of entries</h2>
                    </div>
                </div>

                <?php if (count($moments) > 0): ?>
                    <div class="moment-list">
                        <?php foreach ($moments as $row): ?>
                            <article class="moment-item">
                                <div class="moment-top">
                                    <span class="mood-pill"><?php echo htmlspecialchars($row['mood']); ?></span>
                                    <small><?php echo date('M d, Y', strtotime($row['created_at'] ?? 'now')); ?></small>
                                </div>
                                <p><?php echo nl2br(htmlspecialchars($row['note'])); ?></p>
                                <div class="moment-actions">
                                    <a href="moments/edit.php?id=<?php echo $row['id']; ?>">Edit</a>
                                    <a href="moments/delete.php?id=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure?')">Delete</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No moments yet. Add a new moment to begin your diary.</p>
                    </div>
                <?php endif; ?>
            </section>
        </section>
    </main>

    <footer>
        <p>✨ Keep your moments safe and shining ✨</p>
    </footer>
</body>
</html>
