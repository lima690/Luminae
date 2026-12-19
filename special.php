<?php include("includes/auth.php"); include("config/db.php");
$uid = $_SESSION['user_id'];

$userStmt = $conn->prepare("SELECT name,email,profile_pic FROM users WHERE id=?");
$userStmt->bind_param("i", $uid);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();

// Add group column if not exists
$cols = $conn->query("SHOW COLUMNS FROM special_people LIKE 'person_group'");
if ($cols->num_rows === 0) {
    $conn->query("ALTER TABLE special_people ADD COLUMN person_group VARCHAR(20) DEFAULT 'circle'");
}

$message = '';
$editPerson = null;

// DELETE
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $s = $conn->prepare("DELETE FROM special_people WHERE id=? AND user_id=?");
    $s->bind_param("ii", $del_id, $uid);
    $s->execute();
    $message = '🗑️ Person removed.';
}

// LOAD FOR EDIT
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $es = $conn->prepare("SELECT * FROM special_people WHERE id=? AND user_id=?");
    $es->bind_param("ii", $edit_id, $uid);
    $es->execute();
    $editPerson = $es->get_result()->fetch_assoc();
}

// ADD / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $role        = trim($_POST['role'] ?? '');
    $group       = in_array($_POST['group'] ?? '', ['family','circle']) ? $_POST['group'] : 'circle';
    $edit_id     = (int)($_POST['edit_id'] ?? 0);
    $photoPath   = '';

    if (!empty($_FILES['photo']['name'])) {
        $uploadDir = __DIR__ . '/uploads/special/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $filename   = time() . '_' . basename($_FILES['photo']['name']);
        $targetPath = $uploadDir . $filename;
        if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetPath)) {
            $photoPath = 'uploads/special/' . $filename;
        }
    }

    if ($name) {
        if ($edit_id > 0) {
            if ($photoPath) {
                $upd = $conn->prepare("UPDATE special_people SET name=?, role=?, photo=?, person_group=? WHERE id=? AND user_id=?");
                $upd->bind_param("ssssii", $name, $role, $photoPath, $group, $edit_id, $uid);
            } else {
                $upd = $conn->prepare("UPDATE special_people SET name=?, role=?, person_group=? WHERE id=? AND user_id=?");
                $upd->bind_param("sssii", $name, $role, $group, $edit_id, $uid);
            }
            $upd->execute();
            $message    = '✏️ Person updated.';
            $editPerson = null;
        } else {
            $ins = $conn->prepare("INSERT INTO special_people (user_id, name, role, photo, person_group) VALUES (?,?,?,?,?)");
            $ins->bind_param("issss", $uid, $name, $role, $photoPath, $group);
            $ins->execute();
            $message = '✨ Person added successfully.';
        }
    }
}

// Fetch all, split into groups
$stmt = $conn->prepare("SELECT * FROM special_people WHERE user_id=? ORDER BY person_group, name ASC");
$stmt->bind_param("i", $uid);
$stmt->execute();
$res  = $stmt->get_result();
$family = [];
$circle = [];
while ($row = $res->fetch_assoc()) {
    if (($row['person_group'] ?? 'circle') === 'family') {
        $family[] = $row;
    } else {
        $circle[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Special People - LUMINAE</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .group-tabs {
            display: flex;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
        }
        .group-tab {
            flex: 1;
            text-align: center;
            padding: 0.75rem 1rem;
            border-radius: 18px;
            border: 2px solid #f5e6c0;
            background: #fdf6e8;
            color: #a07030;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
        }
        .group-tab.active {
            background: linear-gradient(135deg, #d4a843, #c4922a);
            color: white;
            border-color: #c4922a;
        }
        .group-section { display: none; }
        .group-section.visible { display: block; }

        .section-group-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.25rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #f5e6c0;
        }
        .section-group-header h3 {
            margin: 0;
            color: #7a4810;
            font-size: 1.15rem;
        }
        .group-badge {
            background: #f5e6c0;
            color: #a07030;
            border-radius: 20px;
            padding: 0.2rem 0.7rem;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .person-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.75rem;
            justify-content: center;
        }
        .btn-edit, .btn-del {
            padding: 0.35rem 0.9rem;
            border-radius: 20px;
            font-size: 0.78rem;
            font-weight: 700;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-edit { background: linear-gradient(135deg, #d4a843, #c4922a); color: white; }
        .btn-del  { background: #f7e8e0; color: #a05030; border: 1px solid #e8c8b0; }
        .btn-edit:hover { opacity: 0.85; }
        .btn-del:hover  { background: #efd8cc; }

        .edit-banner {
            background: linear-gradient(135deg, #fdf6e8, #f5e6c0);
            border: 2px solid #d4a843;
            border-radius: 14px;
            padding: 0.65rem 1rem;
            margin-bottom: 1rem;
            color: #7a5010;
            font-size: 0.88rem;
        }
        .group-toggle {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 0.75rem;
        }
        .group-toggle label {
            flex: 1;
            text-align: center;
            padding: 0.6rem;
            border-radius: 14px;
            border: 2px solid #f5e6c0;
            background: #fdf6e8;
            cursor: pointer;
            font-weight: 700;
            color: #a07030;
            transition: all 0.2s;
        }
        .group-toggle input[type="radio"] { display: none; }
        .group-toggle input[type="radio"]:checked + label {
            background: linear-gradient(135deg, #d4a843, #c4922a);
            color: white;
            border-color: #c4922a;
        }
    </style>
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
                    <span class="profile-note">Special People</span>
                </div>
            </div>
            <ul class="nav-menu">
                <li><a href="dashboard.php">Home</a></li>
                <li><a href="moments.php">Moments</a></li>
                <li><a href="special.php" class="active">Special People</a></li>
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
                        <p class="eyebrow">Special People</p>
                        <h1>Your dearest ones 🌟</h1>
                        <p class="hero-copy">Keep the people who light up your world close inside your diary.</p>
                    </div>
                </div>
            </section>

            <?php if ($message): ?>
                <div class="message success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <!-- ADD / EDIT FORM -->
            <section class="section-card">
                <div class="section-header">
                    <div>
                        <p class="eyebrow"><?php echo $editPerson ? 'Edit Person' : 'Add Person'; ?></p>
                        <h2><?php echo $editPerson ? 'Update profile ✏️' : 'Add someone special ✨'; ?></h2>
                    </div>
                </div>

                <?php if ($editPerson): ?>
                    <div class="edit-banner">✏️ Editing: <strong><?php echo htmlspecialchars($editPerson['name']); ?></strong> &nbsp;|&nbsp; <a href="special.php">Cancel</a></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" class="form-stack">
                    <?php if ($editPerson): ?>
                        <input type="hidden" name="edit_id" value="<?php echo $editPerson['id']; ?>">
                    <?php endif; ?>

                    <label>Group</label>
                    <div class="group-toggle">
                        <input type="radio" name="group" id="g-family" value="family"
                            <?php echo (!$editPerson || ($editPerson['person_group'] ?? 'circle') === 'family') ? 'checked' : ''; ?>>
                        <label for="g-family">🏠 Family</label>
                        <input type="radio" name="group" id="g-circle" value="circle"
                            <?php echo ($editPerson && ($editPerson['person_group'] ?? 'circle') === 'circle') ? 'checked' : ''; ?>>
                        <label for="g-circle">💛 My Circle</label>
                    </div>

                    <label>Name</label>
                    <input type="text" name="name" placeholder="Person's name" required
                           value="<?php echo $editPerson ? htmlspecialchars($editPerson['name']) : ''; ?>">

                    <label>Relation / Description</label>
                    <input type="text" name="role" placeholder="e.g. Mom, Best Friend, Sister..."
                           value="<?php echo $editPerson ? htmlspecialchars($editPerson['role']) : ''; ?>">

                    <label>Photo (optional)</label>
                    <input type="file" name="photo" accept="image/*">

                    <button type="submit" class="primary-btn" style="margin-top:0.5rem;">
                        <?php echo $editPerson ? 'Update Person ✨' : 'Add Person ✨'; ?>
                    </button>
                </form>
            </section>

            <!-- PEOPLE DISPLAY WITH TABS -->
            <section class="section-card">
                <div class="group-tabs">
                    <button class="group-tab active" onclick="showGroup('family', this)">🏠 Family <span class="group-badge"><?php echo count($family); ?></span></button>
                    <button class="group-tab" onclick="showGroup('circle', this)">💛 My Circle <span class="group-badge"><?php echo count($circle); ?></span></button>
                </div>

                <!-- FAMILY -->
                <div class="group-section visible" id="group-family">
                    <?php if (count($family) > 0): ?>
                        <div class="special-grid">
                            <?php foreach ($family as $p): ?>
                                <article class="person-card">
                                    <?php if (!empty($p['photo'])): ?>
                                        <img src="<?php echo htmlspecialchars($p['photo']); ?>" alt="" class="person-avatar-img">
                                    <?php else: ?>
                                        <div class="person-avatar initials"><?php echo strtoupper(substr($p['name'],0,1)); ?></div>
                                    <?php endif; ?>
                                    <h3 class="person-name"><?php echo htmlspecialchars($p['name']); ?></h3>
                                    <p class="person-desc"><?php echo htmlspecialchars($p['role']); ?></p>
                                    <div class="person-actions">
                                        <a href="special.php?edit=<?php echo $p['id']; ?>" class="btn-edit">✏️ Edit</a>
                                        <a href="special.php?delete=<?php echo $p['id']; ?>" class="btn-del"
                                           onclick="return confirm('Remove this person?')">🗑️ Delete</a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state"><p>No family members added yet. Add your first one above 🏠</p></div>
                    <?php endif; ?>
                </div>

                <!-- CIRCLE -->
                <div class="group-section" id="group-circle">
                    <?php if (count($circle) > 0): ?>
                        <div class="special-grid">
                            <?php foreach ($circle as $p): ?>
                                <article class="person-card">
                                    <?php if (!empty($p['photo'])): ?>
                                        <img src="<?php echo htmlspecialchars($p['photo']); ?>" alt="" class="person-avatar-img">
                                    <?php else: ?>
                                        <div class="person-avatar initials"><?php echo strtoupper(substr($p['name'],0,1)); ?></div>
                                    <?php endif; ?>
                                    <h3 class="person-name"><?php echo htmlspecialchars($p['name']); ?></h3>
                                    <p class="person-desc"><?php echo htmlspecialchars($p['role']); ?></p>
                                    <div class="person-actions">
                                        <a href="special.php?edit=<?php echo $p['id']; ?>" class="btn-edit">✏️ Edit</a>
                                        <a href="special.php?delete=<?php echo $p['id']; ?>" class="btn-del"
                                           onclick="return confirm('Remove this person?')">🗑️ Delete</a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state"><p>No circle members yet. Add your friends above 💛</p></div>
                    <?php endif; ?>
                </div>
            </section>

        </section>
    </main>

    <footer>
        <p>✨ Your special people make every moment brighter ✨</p>
    </footer>

    <script>
    function showGroup(group, btn) {
        document.querySelectorAll('.group-section').forEach(s => s.classList.remove('visible'));
        document.querySelectorAll('.group-tab').forEach(b => b.classList.remove('active'));
        document.getElementById('group-' + group).classList.add('visible');
        btn.classList.add('active');
    }
    </script>
</body>
</html>
