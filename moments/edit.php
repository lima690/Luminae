<?php
include("../includes/auth.php");
include("../config/db.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Moment - LUMINAE</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <!-- HEADER -->
    <header>
        <div class="nav-container">
            <a href="../dashboard.php" class="logo">LUMINAE ✨</a>
            <nav class="nav-links">
                <a href="../dashboard.php">← Back to Dashboard</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="box">
            <h2>Edit Your Moment 💭</h2>
            <?php
            $id = $_GET['id'] ?? null;
            $uid = $_SESSION['user_id'];

            if (!$id) {
                echo "<div class='message error'>❌ Invalid moment ID</div>";
            } else {
                $stmt = $conn->prepare("SELECT * FROM moments WHERE id=? AND user_id=?");
                $stmt->bind_param("ii", $id, $uid);
                $stmt->execute();
                $result = $stmt->get_result();
                $moment = $result->fetch_assoc();

                if (!$moment) {
                    echo "<div class='message error'>❌ Moment not found</div>";
                } else {
                    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                        $mood = $_POST['mood'];
                        $note = $_POST['note'];

                        $update_stmt = $conn->prepare("UPDATE moments SET mood=?, note=? WHERE id=? AND user_id=?");
                        $update_stmt->bind_param("ssii", $mood, $note, $id, $uid);
                        $update_stmt->execute();

                        echo "<div class='message success'>✅ Moment updated successfully!</div>";
                        header("refresh:2;url=../moments.php");
                    }
                    ?>
                    <form method="POST">
                        <select name="mood" required>
                            <option value="">Select your mood...</option>
                            <option value="😊 Happy" <?php echo ($moment['mood'] === '😊 Happy') ? 'selected' : ''; ?>>😊 Happy</option>
                            <option value="😢 Sad" <?php echo ($moment['mood'] === '😢 Sad') ? 'selected' : ''; ?>>😢 Sad</option>
                            <option value="😌 Calm" <?php echo ($moment['mood'] === '😌 Calm') ? 'selected' : ''; ?>>😌 Calm</option>
                            <option value="😡 Angry" <?php echo ($moment['mood'] === '😡 Angry') ? 'selected' : ''; ?>>😡 Angry</option>
                        </select>
                        <textarea name="note" required><?php echo htmlspecialchars($moment['note']); ?></textarea>
                        <button type="submit">💾 Save Changes</button>
                    </form>
                    <?php
                }
            }
            ?>
        </div>
    </div>

    <footer>
        <p>✨ Every edit is a chance to reflect ✨</p>
    </footer>
</body>
</html>
