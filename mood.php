<?php include("includes/auth.php"); include("config/db.php");

$uid = $_SESSION['user_id'];
$userStmt = $conn->prepare("SELECT name, email, profile_pic FROM users WHERE id=?");
$userStmt->bind_param("i", $uid);
$userStmt->execute();
$userResult = $userStmt->get_result();
$user = $userResult->fetch_assoc();

// Get mood statistics
$mood_options = ['😊 Happy', '😢 Sad', '😌 Calm', '😡 Angry', '🏆 Proud'];
$mood_counts = [];
foreach($mood_options as $mood_opt) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM moments WHERE user_id=? AND mood=?");
    $stmt->bind_param("is", $uid, $mood_opt);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $mood_counts[$mood_opt] = $data['count'];
}

// Get total moments
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM moments WHERE user_id=?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$count_result = $stmt->get_result();
$count = $count_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mood Calendar - LUMINAE</title>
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
                    <span class="profile-note">Mood Calendar</span>
                </div>
            </div>

            <ul class="nav-menu">
                <li><a href="dashboard.php">Home</a></li>
                <li><a href="moments.php">Moments</a></li>
                <li><a href="special.php">Special People</a></li>
                <li><a href="mood.php" class="active">Mood Calendar</a></li>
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
                        <p class="eyebrow">Mood Calendar</p>
                        <h1>Your emotional journey</h1>
                        <p class="hero-copy">Track your mood patterns and see how your feelings evolve over time.</p>
                    </div>
                </div>
            </section>

            <div class="mood-calendar-grid">
                <section class="section-card mood-chart-card">
                    <div class="section-header">
                        <div>
                            <p class="eyebrow">📊 Overview</p>
                            <h2>Mood Distribution</h2>
                        </div>
                    </div>

                    <div class="chart-container">
                        <canvas id="moodChart" width="300" height="300"></canvas>
                    </div>

                    <div class="chart-legend">
                        <div class="legend-item">
                            <span class="legend-color" style="background: #c4922a;"></span>
                            <span class="legend-text">Happy (<?php echo $mood_counts['😊 Happy']; ?>)</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-color" style="background: #7a9e6a;"></span>
                            <span class="legend-text">Sad (<?php echo $mood_counts['😢 Sad']; ?>)</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-color" style="background: #5a8a6a;"></span>
                            <span class="legend-text">Calm (<?php echo $mood_counts['😌 Calm']; ?>)</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-color" style="background: #c47a5a;"></span>
                            <span class="legend-text">Angry (<?php echo $mood_counts['😡 Angry']; ?>)</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-color" style="background: #d4a843;"></span>
                            <span class="legend-text">Proud (<?php echo $mood_counts['🏆 Proud']; ?>)</span>
                        </div>
                    </div>
                </section>

                <section class="section-card mood-stats-card">
                    <div class="section-header">
                        <div>
                            <p class="eyebrow">📈 Statistics</p>
                            <h2>Your Mood Summary</h2>
                        </div>
                    </div>

                    <div class="mood-stats-content">
                        <div class="stat-highlight">
                            <div class="stat-number"><?php echo $count['total']; ?></div>
                            <div class="stat-label">Total Moments</div>
                        </div>

                        <div class="mood-breakdown">
                            <div class="mood-stat-item">
                                <div class="mood-emoji">😊</div>
                                <div class="mood-info">
                                    <div class="mood-count"><?php echo $mood_counts['😊 Happy']; ?></div>
                                    <div class="mood-name">Happy</div>
                                </div>
                            </div>
                            <div class="mood-stat-item">
                                <div class="mood-emoji">😢</div>
                                <div class="mood-info">
                                    <div class="mood-count"><?php echo $mood_counts['😢 Sad']; ?></div>
                                    <div class="mood-name">Sad</div>
                                </div>
                            </div>
                            <div class="mood-stat-item">
                                <div class="mood-emoji">😌</div>
                                <div class="mood-info">
                                    <div class="mood-count"><?php echo $mood_counts['😌 Calm']; ?></div>
                                    <div class="mood-name">Calm</div>
                                </div>
                            </div>
                            <div class="mood-stat-item">
                                <div class="mood-emoji">😡</div>
                                <div class="mood-info">
                                    <div class="mood-count"><?php echo $mood_counts['😡 Angry']; ?></div>
                                    <div class="mood-name">Angry</div>
                                </div>
                            </div>
                            <div class="mood-stat-item">
                                <div class="mood-emoji">🏆</div>
                                <div class="mood-info">
                                    <div class="mood-count"><?php echo $mood_counts['🏆 Proud']; ?></div>
                                    <div class="mood-name">Proud</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </section>
    </main>

    <footer>
        <p>✨ Every moment shines brightest when shared ✨</p>
        <p style="margin-top: 1rem; font-size: 12px;">Luminae © 2024 - Your Light Within</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const ctx = document.getElementById('moodChart').getContext('2d');
        const moodData = {
            labels: ['Happy', 'Sad', 'Calm', 'Angry', 'Proud'],
            datasets: [{
                data: [<?php echo $mood_counts['😊 Happy']; ?>, <?php echo $mood_counts['😢 Sad']; ?>, <?php echo $mood_counts['😌 Calm']; ?>, <?php echo $mood_counts['😡 Angry']; ?>, <?php echo $mood_counts['🏆 Proud']; ?>],
                backgroundColor: ['#c4922a', '#9fa85a', '#7a9e6a', '#c47a5a', '#d4a843'],
                borderWidth: 2
            }]
        };
        const config = {
            type: 'pie',
            data: moodData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        };
        new Chart(ctx, config);
    </script>
</body>
</html>