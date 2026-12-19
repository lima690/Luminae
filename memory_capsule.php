<?php
error_reporting(0);
ini_set('display_errors', 0);

include("includes/auth.php");
include("config/db.php");
$uid = $_SESSION['user_id'];

$userStmt = $conn->prepare("SELECT name, email, profile_pic FROM users WHERE id=?");
$userStmt->bind_param("i", $uid);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();

// Auto-create gallery table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS gallery (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    photo VARCHAR(255) NOT NULL,
    caption VARCHAR(255) DEFAULT '',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");

$message = '';
$editItem = null;

// DELETE
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $sel = $conn->prepare("SELECT photo FROM gallery WHERE id=? AND user_id=?");
    $sel->bind_param("ii", $del_id, $uid);
    $sel->execute();
    $row = $sel->get_result()->fetch_assoc();
    if ($row) {
        $filePath = __DIR__ . '/' . $row['photo'];
        if (file_exists($filePath)) @unlink($filePath);
        $del = $conn->prepare("DELETE FROM gallery WHERE id=? AND user_id=?");
        $del->bind_param("ii", $del_id, $uid);
        $del->execute();
        $message = '🗑️ Photo deleted.';
    }
}

// LOAD FOR EDIT
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $es = $conn->prepare("SELECT * FROM gallery WHERE id=? AND user_id=?");
    $es->bind_param("ii", $edit_id, $uid);
    $es->execute();
    $editItem = $es->get_result()->fetch_assoc();
}

// ADD / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $caption = trim($_POST['caption'] ?? '');
    $edit_id = (int)($_POST['edit_id'] ?? 0);
    $photoPath = '';

    if (!empty($_FILES['photo']['name'])) {
        $uploadDir = __DIR__ . '/uploads/gallery/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (in_array($ext, $allowed)) {
            $filename   = time() . '_' . mt_rand(100,999) . '.' . $ext;
            $targetPath = $uploadDir . $filename;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetPath)) {
                $photoPath = 'uploads/gallery/' . $filename;
            }
        }
    }

    if ($edit_id > 0) {
        if ($photoPath) {
            $old = $conn->prepare("SELECT photo FROM gallery WHERE id=? AND user_id=?");
            $old->bind_param("ii", $edit_id, $uid);
            $old->execute();
            $oldRow = $old->get_result()->fetch_assoc();
            if ($oldRow && file_exists(__DIR__ . '/' . $oldRow['photo'])) {
                @unlink(__DIR__ . '/' . $oldRow['photo']);
            }
            $upd = $conn->prepare("UPDATE gallery SET caption=?, photo=? WHERE id=? AND user_id=?");
            $upd->bind_param("ssii", $caption, $photoPath, $edit_id, $uid);
        } else {
            $upd = $conn->prepare("UPDATE gallery SET caption=? WHERE id=? AND user_id=?");
            $upd->bind_param("sii", $caption, $edit_id, $uid);
        }
        $upd->execute();
        $message  = '✏️ Photo updated!';
        $editItem = null;
    } elseif ($photoPath) {
        $ins = $conn->prepare("INSERT INTO gallery (user_id, photo, caption) VALUES (?,?,?)");
        $ins->bind_param("iss", $uid, $photoPath, $caption);
        $ins->execute();
        $message = '✨ Photo added to your gallery!';
    } else {
        $message = '⚠️ Please choose a photo to upload.';
    }
}

// Fetch all gallery items
$stmt = $conn->prepare("SELECT * FROM gallery WHERE user_id=? ORDER BY created_at DESC");
$stmt->bind_param("i", $uid);
$stmt->execute();
$photos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Gallery - LUMINAE</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .gallery-hero {
            background: linear-gradient(135deg, rgba(253,246,232,.97), rgba(245,230,192,.97));
            border: 1.5px solid #f5e6c0;
            border-radius: 24px;
            padding: 1.5rem 1.8rem 1.8rem;
            box-shadow: 0 20px 50px rgba(196,146,42,.1);
            margin-bottom: 1.5rem;
        }
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1.1rem;
            margin-top: 0.5rem;
        }
        .gallery-item {
            border-radius: 20px;
            overflow: hidden;
            background: #fff;
            border: 1.5px solid #f5e6c0;
            box-shadow: 0 8px 28px rgba(196,146,42,.1);
            transition: transform .2s, box-shadow .2s;
            position: relative;
        }
        .gallery-item:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 40px rgba(196,146,42,.18);
        }
        .gallery-img-wrap {
            width: 100%;
            aspect-ratio: 1 / 1;
            overflow: hidden;
            cursor: pointer;
        }
        .gallery-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform .3s;
        }
        .gallery-item:hover .gallery-img-wrap img {
            transform: scale(1.05);
        }
        .gallery-caption {
            padding: 0.65rem 0.85rem 0.5rem;
            font-size: 0.84rem;
            color: #5a3a18;
            font-weight: 600;
            line-height: 1.4;
            min-height: 2.4rem;
        }
        .gallery-caption.empty {
            color: #c0a070;
            font-style: italic;
            font-weight: 400;
        }
        .gallery-item-actions {
            display: flex;
            gap: 0.4rem;
            padding: 0 0.7rem 0.75rem;
        }
        .gal-btn {
            flex: 1;
            text-align: center;
            padding: 0.35rem 0.5rem;
            border-radius: 14px;
            font-size: 0.76rem;
            font-weight: 700;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: opacity .2s;
        }
        .gal-edit {
            background: linear-gradient(135deg, #d4a843, #c4922a);
            color: #fff;
        }
        .gal-delete {
            background: #f7e8e0;
            color: #a05030;
            border: 1px solid #e8c8b0;
        }
        .gal-edit:hover, .gal-delete:hover { opacity: 0.82; }
        .gallery-date {
            font-size: 0.72rem;
            color: #b09060;
            padding: 0 0.85rem 0.6rem;
            display: block;
        }
        .upload-card {
            background: linear-gradient(135deg, rgba(255,255,255,.98), rgba(253,246,232,.97));
            border: 1.5px solid #f5e6c0;
            border-radius: 24px;
            padding: 1.4rem 1.5rem;
            box-shadow: 0 12px 32px rgba(196,146,42,.08);
            margin-bottom: 1.5rem;
        }
        .upload-card .section-header { margin-bottom: 1rem; }
        .edit-banner-gal {
            background: linear-gradient(135deg, #fdf6e8, #f5e6c0);
            border: 2px solid #d4a843;
            border-radius: 14px;
            padding: 0.65rem 1rem;
            margin-bottom: 1rem;
            color: #7a5010;
            font-size: 0.88rem;
        }
        .lightbox-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(20,10,0,.85);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            padding: 1rem;
        }
        .lightbox-overlay.open { display: flex; }
        .lightbox-img {
            max-width: 90vw;
            max-height: 80vh;
            border-radius: 18px;
            box-shadow: 0 30px 80px rgba(0,0,0,.5);
            object-fit: contain;
        }
        .lightbox-caption {
            color: #f5e6c0;
            margin-top: 1rem;
            font-size: 1rem;
            font-weight: 600;
            text-align: center;
            max-width: 600px;
        }
        .lightbox-close {
            position: absolute;
            top: 1.2rem;
            right: 1.5rem;
            color: #f5e6c0;
            font-size: 2rem;
            cursor: pointer;
            line-height: 1;
            border: none;
            background: none;
            font-weight: 700;
        }
        .lightbox-close:hover { color: #fff; }
        .gallery-empty {
            background: linear-gradient(135deg, rgba(255,255,255,.97), rgba(253,246,232,.97));
            border: 1.5px solid #f5e6c0;
            border-radius: 24px;
            padding: 3rem 1.5rem;
            text-align: center;
            box-shadow: 0 16px 36px rgba(196,146,42,.08);
        }
        .gallery-empty .ge-icon { font-size: 3rem; margin-bottom: 0.75rem; }
        .gallery-empty p { color: #a07030; font-size: 0.97rem; line-height: 1.8; }
        .photo-count-badge {
            display: inline-block;
            background: #fff5d9;
            border: 1.5px solid #f2e0ad;
            border-radius: 50px;
            padding: 0.3rem 0.9rem;
            font-size: 0.8rem;
            font-weight: 700;
            color: #7a5010;
            margin-top: 0.5rem;
        }
        @media(max-width:600px) {
            .gallery-grid { grid-template-columns: repeat(2, 1fr); gap: 0.75rem; }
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
                <span class="profile-note">My Gallery</span>
            </div>
        </div>
        <ul class="nav-menu">
            <li><a href="dashboard.php">Home</a></li>
            <li><a href="moments.php">Moments</a></li>
            <li><a href="special.php">Special People</a></li>
            <li><a href="mood.php">Mood Calendar</a></li>
            <li><a href="memory_capsule.php" class="active">My Gallery 🖼️</a></li>
            <li><a href="budget.php">Budget 💰</a></li>
            <li><a href="settings.php">Settings</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </aside>

    <section class="dashboard-main">

        <section class="hero-card gallery-hero">
            <div class="hero-header">
                <div>
                    <p class="eyebrow" style="color:#c4922a;">My Gallery</p>
                    <h1 style="color:#5a3010;">Your special moments 🖼️</h1>
                    <p class="hero-copy" style="color:#8a5820;">Keep your most precious photos right here — memories you never want to forget.</p>
                    <?php if (count($photos) > 0): ?>
                        <div class="photo-count-badge">📸 <?php echo count($photos); ?> photo<?php echo count($photos) !== 1 ? 's' : ''; ?> saved</div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <!-- ADD / EDIT FORM -->
        <section class="upload-card">
            <div class="section-header">
                <div>
                    <p class="eyebrow"><?php echo $editItem ? 'Edit Photo' : 'Add Photo'; ?></p>
                    <h2><?php echo $editItem ? 'Update your photo ✏️' : 'Add a special photo ✨'; ?></h2>
                </div>
            </div>

            <?php if ($editItem): ?>
                <div class="edit-banner-gal">
                    ✏️ Editing photo &nbsp;|&nbsp; <a href="memory_capsule.php" style="color:#c4922a;font-weight:700;">Cancel</a>
                </div>
                <?php if (!empty($editItem['photo'])): ?>
                    <div style="margin-bottom:0.75rem;">
                        <img src="<?php echo htmlspecialchars($editItem['photo']); ?>"
                             style="height:90px;border-radius:14px;object-fit:cover;border:2px solid #f5e6c0;" alt="Current">
                        <p style="font-size:0.78rem;color:#a07030;margin-top:0.3rem;">Current photo — upload new one to replace</p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="form-stack">
                <?php if ($editItem): ?>
                    <input type="hidden" name="edit_id" value="<?php echo $editItem['id']; ?>">
                <?php endif; ?>

                <label>Photo <?php echo $editItem ? '<span style="color:#b09060;font-weight:400;">(leave empty to keep current)</span>' : ''; ?></label>
                <input type="file" name="photo" accept="image/*" <?php echo $editItem ? '' : 'required'; ?>>

                <label>Caption <span style="color:#b09060;font-weight:400;">(optional)</span></label>
                <input type="text" name="caption"
                       placeholder="Describe this moment..."
                       value="<?php echo $editItem ? htmlspecialchars($editItem['caption']) : ''; ?>">

                <button type="submit" class="primary-btn" style="margin-top:0.5rem;">
                    <?php echo $editItem ? 'Update Photo ✨' : 'Add to Gallery 📸'; ?>
                </button>
            </form>
        </section>

        <!-- GALLERY GRID -->
        <section class="section-card">
            <div class="section-header">
                <div>
                    <p class="eyebrow">Your Collection</p>
                    <h2>Special Pictures 💛</h2>
                </div>
            </div>

            <?php if (count($photos) > 0): ?>
                <div class="gallery-grid">
                    <?php foreach ($photos as $p): ?>
                        <article class="gallery-item">
                            <div class="gallery-img-wrap"
                                 onclick="openLightbox('<?php echo htmlspecialchars($p['photo']); ?>', '<?php echo htmlspecialchars(addslashes($p['caption'])); ?>')">
                                <img src="<?php echo htmlspecialchars($p['photo']); ?>"
                                     alt="<?php echo htmlspecialchars($p['caption'] ?: 'Gallery photo'); ?>"
                                     loading="lazy">
                            </div>
                            <?php if (!empty($p['caption'])): ?>
                                <div class="gallery-caption"><?php echo htmlspecialchars($p['caption']); ?></div>
                            <?php else: ?>
                                <div class="gallery-caption empty">No caption</div>
                            <?php endif; ?>
                            <span class="gallery-date"><?php echo date('M j, Y', strtotime($p['created_at'])); ?></span>
                            <div class="gallery-item-actions">
                                <a href="memory_capsule.php?edit=<?php echo $p['id']; ?>" class="gal-btn gal-edit">✏️ Edit</a>
                                <a href="memory_capsule.php?delete=<?php echo $p['id']; ?>" class="gal-btn gal-delete"
                                   onclick="return confirm('Delete this photo?')">🗑️ Delete</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="gallery-empty">
                    <div class="ge-icon">📷</div>
                    <p>Your gallery is empty.<br>Add your first special photo using the form above ✨</p>
                </div>
            <?php endif; ?>
        </section>

    </section>
</main>

<!-- LIGHTBOX -->
<div class="lightbox-overlay" id="lightbox" onclick="closeLightbox(event)">
    <button class="lightbox-close" onclick="closeLightbox()">✕</button>
    <img class="lightbox-img" id="lightbox-img" src="" alt="">
    <div class="lightbox-caption" id="lightbox-caption"></div>
</div>

<footer>
    <p style="color:#c4922a;">✨ Every photo holds a memory that glows forever ✨</p>
</footer>

<script>
function openLightbox(src, caption) {
    document.getElementById('lightbox-img').src = src;
    document.getElementById('lightbox-caption').textContent = caption || '';
    document.getElementById('lightbox').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeLightbox(e) {
    if (!e || e.target === document.getElementById('lightbox') || e.target.classList.contains('lightbox-close')) {
        document.getElementById('lightbox').classList.remove('open');
        document.body.style.overflow = '';
    }
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeLightbox();
});
</script>
</body>
</html>
